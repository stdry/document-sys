<?php

namespace App\Livewire;

use App\Models\Folder;
use App\Models\User;
use App\Services\PermissionService;
use App\Services\SearchService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

class Search extends Component
{
    use WithFileUploads, LivewireAlert;

    #[Url(as: 'q')]
    public $query;

    public $all_folders, $all_users = [], $folders, $files, $count = 0, $limit = 20, $perPage = 20;
    public $search_on = 'all', $link;
    public $filter_folder, $filter_uploader, $filter_extension, $advanced_search = false;
    public $filter_by_date, $filter_date_start, $filter_date_end;
    public $sort_by = 'created_at', $sort_by_name = 'ASC', $sort_by_date = 'DESC', $sort_dir = 'DESC';
    public $upload_file, $parsed_text, $file_parsed_text = [];
    public $loading = false;

    protected $listeners = ['folders', 'confirmFileDelete', 'onOcrSearchFindData'];

    public function mount()
    {
        abort_unless(Auth::check() && Auth::user()->can('files.view'), 403);
        $this->query = request()->q;
        $this->filter_folder = request()->folder ?? request()->filter_folder;
        $this->link = config('app.url') . Request::getRequestUri();

        $permissions = app(PermissionService::class);
        $this->all_folders = $permissions->filterVisibleFolders(Folder::orderBy('name'), Auth::user())->get();
        $this->all_users = User::orderBy('name')->get(['id', 'name', 'email']);

        $this->setTables();
    }

    public function updatedSortByName()
    {
        $this->sort_by = 'name';
        $this->sort_dir = $this->sort_by_name;
        $this->setTables();
    }

    public function updatedSortByDate()
    {
        $this->sort_by = 'created_at';
        $this->sort_dir = $this->sort_by_date;
        $this->setTables();
    }

    public function advancedSearch()
    {
        $this->advanced_search = ! $this->advanced_search;
    }

    public function resetFilters(): void
    {
        $this->reset(['filter_folder', 'filter_uploader', 'filter_extension', 'filter_date_start', 'filter_date_end']);
        $this->search_on = 'all';
        $this->setTables();
    }

    public function loadMore(): void
    {
        $this->limit += $this->perPage;
        $this->setTables();
    }

    public function setTables()
    {
        $user = Auth::user();
        if (! $user) {
            $this->folders = collect();
            $this->files = collect();
            $this->count = 0;
            return;
        }

        $hasFilter = filled($this->query)
            || filled($this->parsed_text)
            || filled($this->filter_folder)
            || filled($this->filter_uploader)
            || filled($this->filter_extension)
            || filled($this->filter_date_start)
            || filled($this->filter_date_end);

        if (! $hasFilter) {
            $this->folders = collect();
            $this->files = collect();
            $this->count = 0;
            return;
        }

        $result = app(SearchService::class)->search($user, [
            'query' => $this->query ?: $this->parsed_text,
            'search_on' => $this->search_on ?: 'all',
            'folder_id' => $this->filter_folder ?: null,
            'uploader_id' => $this->filter_uploader ?: null,
            'extension' => $this->filter_extension ?: null,
            'date_start' => $this->filter_date_start ?: null,
            'date_end' => $this->filter_date_end ?: null,
            'sort_by' => $this->sort_by ?: 'created_at',
            'sort_dir' => $this->sort_dir ?: 'desc',
        ]);

        $this->folders = $result['folders']->take($this->limit);
        $this->files = $result['files']->take($this->limit);
        $this->count = $result['total'];
    }

    public function render()
    {
        return view('livewire.search');
    }
}
