<?php

namespace App\Livewire;

use App\Models\File;
use App\Models\Folder;
use Illuminate\Support\Facades\Request;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\Url;

class RecycleBin extends Component
{
    use WithFileUploads, LivewireAlert;
    #[Url]

    public $files, $folders;
    public $curent_link;

    public function mount()
    {
        $this->curent_link = Request::url();
        $this->loadItems();
    }

    public function loadItems()
    {
        $this->files = File::onlyTrashed()->orderByDesc('deleted_at')->get();
        $this->folders = Folder::onlyTrashed()->orderByDesc('deleted_at')->get();
    }

    public function restore($id)
    {
        $file = File::withTrashed()->findOrFail($id);
        $file->restore();
        $text = "Restored file" . ' : <a href="' . route('file.index') . '?uuid=' . $file->id . '">' . e($file->name) . "</a>";
        $file->newActivity($file->id, $text);
        $this->loadItems();
        session()->flash('success', 'File restored.');
    }

    public function restoreFolder($id)
    {
        $folder = Folder::withTrashed()->findOrFail($id);
        $folder->restore();
        $text = "Restored folder" . ' : <a href="' . route('folder.index') . '?uuid=' . $folder->id . '">' . e($folder->name) . "</a>";
        $folder->newActivity($folder->id, $text);
        $this->loadItems();
        session()->flash('success', 'Folder restored.');
    }

    public function deletePermanently($id)
    {
        $file = File::withTrashed()->findOrFail($id);
        foreach ($file->attachments as $attachment) {
            $path = ltrim((string) $attachment->file, '/');
            if ($path !== '') {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
            }
        }
        $file->attachments()->delete();
        $file->forceDelete();
        $this->loadItems();
        session()->flash('success', 'File permanently deleted.');
    }

    public function render()
    {
        return view('livewire.recycle-bin');
    }
}
