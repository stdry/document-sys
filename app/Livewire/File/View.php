<?php

namespace App\Livewire\File;

use App\Models\File;
use App\Services\PreviewService;
use App\Services\WatermarkService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;

class View extends Component
{
    #[Url]
    public $uuid;

    public $file;
    public array $previewMeta = [];
    public string $previewUrl = '';
    public ?string $downloadUrl = null;
    public bool $canDownload = false;
    public ?string $watermarkText = null;

    public function mount()
    {
        abort_unless(Auth::check(), 403);
        $this->uuid = $this->uuid ?: request()->query('uuid');
        abort_unless($this->uuid, 404);

        $this->file = File::with('attachment')->findOrFail($this->uuid);
        abort_unless(Gate::allows('view', $this->file), 403);

        $this->previewMeta = app(PreviewService::class)->resolvePreview($this->file);
        $this->previewUrl = route('admin.preview.file', $this->file->id);
        $this->canDownload = Gate::allows('download', $this->file);
        $this->downloadUrl = $this->canDownload ? route('public.download.files', $this->file->id) : null;
        $this->watermarkText = app(WatermarkService::class)->buildText(Auth::user());
    }

    public function render()
    {
        return view('livewire.file.view')->layout('livewire.layouts.public');
    }
}
