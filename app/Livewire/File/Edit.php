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

    public function mount()
    {
        abort_unless(Auth::check(), 403);
        $this->uuid = $this->uuid ?: request()->query('uuid');
        if (! $this->uuid) {
            return redirect()->route('folder.index');
        }

        $this->curent_link = Request::url() . '?uuid=' . $this->uuid;
        $this->file = File::findOrFail($this->uuid);
        abort_unless(Gate::allows('update', $this->file), 403);

        $this->name = $this->file->name;
        $this->verified_by = $this->file->verified_by;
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
        $metadata->update(['value' => $validatedValue]);
        DB::commit();

        return redirect($this->curent_link);
    }

    public function render()
    {
        return view('livewire.file.edit');
    }
}
