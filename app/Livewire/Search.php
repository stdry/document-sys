<?php

namespace App\Livewire;

use App\Models\File;
use App\Models\Folder;
use App\Services\PermissionService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Env;
use Livewire\Component;
use Illuminate\Support\Facades\Request;
use Livewire\Attributes\Url;

// OCR
use Alimranahmed\LaraOCR\Services\OcrAbstract;
use App\Http\Controllers\Controller;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\WithFileUploads;
use OCR;
use Illuminate\Support\Facades\Http;

class Search extends Component
{
    use WithFileUploads, LivewireAlert;

    #[Url]

    public $pdfco_url = 'https://api.pdf.co/v1/pdf/';
    public $all_folders, $folders, $files, $count, $limit = 20;
    public $query, $search_on = 'all', $link;
    public $filter_folder, $advanced_search, $filter_by_date, $filter_date_start, $filter_date_end;
    public $sort_by, $sort_by_name = "ASC", $sort_by_date = "ASC";
    public $upload_file, $parsed_text, $file_parsed_text = [];

    public $loading = true;

    protected $listeners = ['folders', 'confirmFileDelete', 'onOcrSearchFindData'];

    public function mount()
    {
        abort_unless(Auth::check() && Auth::user()->can('files.view'), 403);
        $this->query = request()->q;
        $this->filter_folder = request()->filter_folder;
        $this->link = env("APP_URL") . Request::getRequestUri();

        $permissions = app(PermissionService::class);
        $this->all_folders = $permissions->filterVisibleFolders(Folder::orderBy('created_at'), Auth::user())->get();

        $this->filter_folder = request()->folder;
        $this->setTables();
    }

    public function updatedSortByName()
    {
        $this->sort_by = 'name';
        $this->setTables();
    }

    public function updatedSortByDate()
    {
        $this->sort_by = 'created_at';
        $this->setTables();
    }

    public function advancedSearch()
    {
        $this->advanced_search = $this->advanced_search ? false : true;
    }

    public function updatedUploadFile()
    {
        if ($this->parsed_text) {
            $this->loading = true;
            $this->parsed_text = null;
        }

        $file_ext = $this->upload_file->getClientOriginalExtension();

        if ($file_ext == 'pdf' || $file_ext == 'PDF') {
            $url = route('public.tmp.preview.files', $this->upload_file->getFileName());

            $this->parsed_text = $this->pdf_to_text($url);
        } else {

            $ocr = app()->make(OcrAbstract::class);

            $this->parsed_text = $ocr->scan($this->upload_file->getPathName());
        }

        $this->setTables();
    }

    public function setTables()
    {
        if ($this->query || $this->parsed_text) {
            $folders = Folder::where(function ($query) {
                $query->when($this->search_on == 'all', function ($query) {
                    $query->where('name', 'like', '%' . $this->query . '%')
                        ->orWhere('description', 'like', '%' . $this->query . '%');
                });
            })
                ->where(function ($query) {
                    $query->when($this->search_on == 'folder_name', function ($query) {
                        $query->where('name', 'like', '%' . $this->query . '%');
                    });
                })
                ->where(function ($query) {
                    $query->when($this->search_on == 'metadata', function ($query) {
                        $query->whereHas('metadatas', function ($query) {
                            $query->where('name', 'like', '%' . $this->query . '%')
                                ->orWhere('value', 'like', '%' . $this->query . '%');
                        });
                    });
                })->where(function ($query) {
                    $query->when($this->search_on == 'notes', function ($query) {
                        $query->where('description', 'like', '%' . $this->query . '%'); // description
                    });
                })
                // where('name', 'like', '%' . $this->query . '%')
                ->when(!empty($this->filter_folder), function ($query) {
                    $query->where('parent_id', $this->filter_folder);
                })
                ->when(!empty($this->sort_by), function ($query) {
                    if ($this->sort_by == 'name') {
                        $query->orderBy($this->sort_by, $this->sort_by_name);
                    } elseif ($this->sort_by == 'created_at') {
                        $query->orderBy($this->sort_by, $this->sort_by_name);
                    }
                })
                ->when(!empty($this->filter_date_start) || !empty($this->filter_date_end), function ($query) {
                    $from = $this->filter_date_start ? Carbon::parse($this->filter_date_start)->startOfDay() : null;
                    $to = $this->filter_date_end ? Carbon::parse($this->filter_date_end)->endOfDay() : null;
                    if ($from && $to) {
                        $query->whereBetween('created_at', [$from, $to]);
                    } elseif ($from) {
                        $query->where('created_at', '>=', $from);
                    } elseif ($to) {
                        $query->where('created_at', '<=', $to);
                    }
                });


            $files = File::where(function ($query) {
                $query->when($this->search_on == 'all', function ($query) {
                    $query->where('name', 'like', '%' . $this->query . '%')
                        ->orWhere('description', 'like', '%' . $this->query . '%');
                })->when($this->search_on == 'ocr', function ($query) {

                    $ids = [];
                    foreach ($query->get() as $key => $value) {
                        if ($value->attachment) {
                            $file_ext = $value->attachment->file_type;

                            if ($file_ext == 'pdf' || $file_ext == 'PDF') {

                                $url = route('public.ext.preview.files', $value->id);
                                $file = $this->pdf_to_text($url);
                            } else {

                                $service = app(\App\Services\DocumentStorageService::class);
                                $path = $service->resolveFilePath($value);
                                if (! $path || ! is_file($path)) { continue; }
                                try {
                                    $ocr = app()->make(OcrAbstract::class);
                                    $file = $ocr->scan($path);
                                } catch (\Throwable $e) {
                                    continue;
                                }
                            }

                            // Match ocr extract with parsed text
                            if (stripos($file, $this->parsed_text) !== FALSE) {
                                $ids[] = $value->id;
                            }
                        }
                    }

                    $query->whereIn('id', $ids); // content
                    $this->loading = false;
                });
            })
                ->where(function ($query) {
                    $query->when($this->search_on == 'file_name', function ($query) {
                        $query->where('name', 'like', '%' . $this->query . '%');
                    });
                })
                ->where(function ($query) {
                    $query->when($this->search_on == 'metadata', function ($query) {
                        $query->whereHas('metadatas', function ($query) {
                            $query->where('name', 'like', '%' . $this->query . '%')
                                ->orWhere('value', 'like', '%' . $this->query . '%');
                        });
                    });
                })->where(function ($query) {
                    $query->when($this->search_on == 'notes', function ($query) {
                        $query->where('description', 'like', '%' . $this->query . '%'); // description
                    });
                })->where(function ($query) {
                    $query->when($this->search_on == 'content', function ($query) {

                        $ids = [];
                        foreach ($query->get() as $key => $value) {
                            if ($value->attachment) {

                                $service = app(\App\Services\DocumentStorageService::class);
                                $path = $service->resolveFilePath($value);
                                if (! $path || ! is_file($path)) { continue; }
                                $file = @file_get_contents($path);
                                if (is_string($file) && $this->query && stripos($file, $this->query) !== false) {
                                    $ids[] = $value->id;
                                }
                            }
                        }

                        $query->whereIn('id', $ids); // content
                    });
                })
                ->when(!empty($this->filter_folder), function ($query) {
                    $query->where('folder_id', $this->filter_folder);
                })
                ->when(!empty($this->sort_by), function ($query) {
                    if ($this->sort_by == 'name') {
                        $query->orderBy($this->sort_by, $this->sort_by_name);
                    } elseif ($this->sort_by == 'created_at') {
                        $query->orderBy($this->sort_by, $this->sort_by_name);
                    }
                })
                ->when(!empty($this->filter_by_date) || !empty($this->filter_date_end), function ($query) {
                    $from = $this->filter_date_start ? Carbon::parse($this->filter_date_start)->startOfDay() : null;
                    $to = $this->filter_date_end ? Carbon::parse($this->filter_date_end)->endOfDay() : null;
                    if ($from && $to) {
                        $query->whereBetween('created_at', [$from, $to]);
                    } elseif ($from) {
                        $query->where('created_at', '>=', $from);
                    } elseif ($to) {
                        $query->where('created_at', '<=', $to);
                    }
                });
            $permissions = app(PermissionService::class);
            $user = Auth::user();
            if ($user) {
                $folders = $permissions->filterVisibleFolders($folders, $user);
                $files = $permissions->filterVisibleFiles($files, $user);
            }

            $this->folders = ($this->search_on == 'file_name' || $this->search_on == 'content' || $this->search_on == 'ocr') ? collect() : $folders->get();
            $this->files =  $this->search_on == 'folder_name' ? collect() : $files->get();

            $this->count = $this->folders->count() + $this->files->count();
        } else {
            $this->folders = [];
            $this->files =  [];

            $this->count = 0;
        }
    }

    public function pdf_to_text($url)
    {
        $apiKey = config('services.pdfco.key');
        $baseUrl = rtrim((string) config('services.pdfco.base_url', $this->pdfco_url), '/');
        if (! $apiKey) {
            return '';
        }

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'x-api-key' => $apiKey
        ])->post($baseUrl . '/convert/to/text', [
            'url' => $url,
            'inline' => true,
            'async' => false,
        ]);

        $response = json_decode($response->getBody()->getContents());

        return $response->body;
    }

    public function render()
    {
        return view('livewire.search');
    }
}
