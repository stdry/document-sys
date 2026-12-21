<?php

namespace App\Livewire\File;

use App\Models\File;
use App\Models\Metadata;
use App\Services\MetadataService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Request;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;

class Edit extends Component
{
    use WithFileUploads, LivewireAlert;

    #[Url]
    public $uuid;
    public $tags = [];
    public $file, $name, $verified_by, $date, $due_date, $description;

    public $metadata_name, $metadata_description, $metadata_data_type, $metadata_allow_multiple_use, $selected_metadata_id, $selected_metadata_name, $selected_metadata_value;
    public $curent_link;
    public array $metadataValues = [];
    public $metadataDefinitions = [];

    public function mount()
    {
        abort_unless(Auth::check(), 403);
        $this->uuid = $this->uuid ?: request()->query('uuid');
        if (! $this->uuid) {
            return redirect()->route('folder.index');
        }

        $this->curent_link = Request::url() . '?uuid=' . $this->uuid;
        $this->file = File::with('metadatas')->findOrFail($this->uuid);
        abort_unless(Gate::allows('update', $this->file), 403);

        $this->name = $this->file->name;
        $this->verified_by = $this->file->verified_by;
        $this->date = $this->file->date ? \Carbon\Carbon::parse($this->file->date)->format('Y-m-d') : null;
        $this->due_date = $this->file->due_date ? \Carbon\Carbon::parse($this->file->due_date)->format('Y-m-d') : null;
        $this->description = $this->file->description;

        $this->loadMetadata();
    }

    public function loadMetadata(): void
    {
        $service = app(MetadataService::class);
        $ext = strtolower((string) pathinfo((string) $this->file->name, PATHINFO_EXTENSION));
        $defs = $service->definitionsFor($this->file->folder_id, $ext);
        $existing = $this->file->metadatas->keyBy(fn($m) => mb_strtolower((string)$m->name));

        $this->metadataDefinitions = $defs->map(function ($def) use ($existing) {
            $row = $existing->get(mb_strtolower((string)$def->name));
            $key = (string)$def->id;
            $this->metadataValues[$key] = $row?->value;
            return [
                'id' => $def->id,
                'name' => $def->name,
                'field_type' => $def->field_type ?: $def->data_type ?: 'text',
                'is_required' => (bool) ($def->getAttribute('is_required_effective') ?? $def->is_required),
                'options' => $def->option_list,
                'existing_metadata_id' => $row?->id,
            ];
        })->all();
    }

    public function store_metadata()
    {
        abort_unless($this->file && Gate::allows('update', $this->file), 403);
        $this->validate([
            'metadata_name' => 'required|string|max:255',
            'metadata_data_type' => 'nullable|string|max:50',
        ]);

        DB::beginTransaction();
        $this->file->metadatas()->create([
            'file_id' => $this->uuid,
            'name' => $this->metadata_name,
            'description' => $this->metadata_description,
            'data_type' => $this->metadata_data_type ?: 'text',
            'field_type' => $this->metadata_data_type ?: 'text',
            'allow_multiple_use' => (bool) $this->metadata_allow_multiple_use,
        ]);
        DB::commit();
        return redirect($this->curent_link);
    }

    public function setSelectedMetadata($id, $name)
    {
        $this->selected_metadata_id = $id;
        $this->selected_metadata_name = $name;
    }

    public function store_metadata_value()
    {
        abort_unless($this->file && Gate::allows('update', $this->file), 403);
        $metadata = Metadata::where('file_id', $this->file->id)->findOrFail($this->selected_metadata_id);
        $validatedValue = app(MetadataService::class)->validateValue($metadata, $this->selected_metadata_value);

        DB::beginTransaction();
        $metadata->update(['value' => is_bool($validatedValue) ? ($validatedValue ? '1' : '0') : $validatedValue]);
        DB::commit();

        return redirect($this->curent_link);
    }

    public function save()
    {
        abort_unless($this->file && Gate::allows('update', $this->file), 403);

        $this->validate([
            'name' => 'required|string|max:255',
            'date' => 'nullable|date',
            'due_date' => 'nullable|date',
            'description' => 'nullable|string',
        ]);

        $service = app(MetadataService::class);
        $rules = [];
        $attrs = [];
        foreach ($this->metadataDefinitions as $def) {
            $id = (string)$def['id'];
            $metaModel = new Metadata([
                'name' => $def['name'],
                'field_type' => $def['field_type'],
                'data_type' => $def['field_type'],
                'is_required' => $def['is_required'],
                'options' => is_array($def['options']) ? json_encode($def['options']) : $def['options'],
            ]);
            $rules['metadataValues.'.$id] = $service->rulesFor($metaModel);
            $attrs['metadataValues.'.$id] = $def['name'];
        }
        if ($rules) {
            $this->validate($rules, [], $attrs);
        }

        DB::transaction(function () use ($service) {
            $this->file->update([
                'name' => $this->name,
                'verified_by' => $this->verified_by,
                'date' => $this->date ?: null,
                'due_date' => $this->due_date ?: null,
                'description' => $this->description,
            ]);

            foreach ($this->metadataDefinitions as $def) {
                $id = (string)$def['id'];
                $raw = $this->metadataValues[$id] ?? null;
                $metaModel = new Metadata([
                    'name' => $def['name'],
                    'field_type' => $def['field_type'],
                    'data_type' => $def['field_type'],
                    'is_required' => $def['is_required'],
                    'options' => is_array($def['options']) ? json_encode($def['options']) : $def['options'],
                ]);
                $value = $service->validateValue($metaModel, $raw);
                if ($value === null || $value === '') {
                    // delete existing value row if any
                    if (!empty($def['existing_metadata_id'])) {
                        Metadata::where('file_id', $this->file->id)->where('id', $def['existing_metadata_id'])->delete();
                    }
                    continue;
                }

                $payload = [
                    'file_id' => $this->file->id,
                    'name' => $def['name'],
                    'data_type' => $def['field_type'],
                    'field_type' => $def['field_type'],
                    'is_required' => (bool)$def['is_required'],
                    'value' => is_bool($value) ? ($value ? '1' : '0') : $value,
                ];

                if (!empty($def['existing_metadata_id'])) {
                    Metadata::where('file_id', $this->file->id)->where('id', $def['existing_metadata_id'])->update(['value' => $payload['value']]);
                } else {
                    $this->file->metadatas()->create($payload);
                }
            }
        });

        session()->flash('success', 'File updated successfully.');
        return redirect()->route('file.index', ['uuid' => $this->file->id]);
    }

    public function render()
    {
        return view('livewire.file.edit');
    }
}
