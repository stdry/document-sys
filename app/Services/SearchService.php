<?php

namespace App\Services;

use App\Models\File;
use App\Models\Folder;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class SearchService
{
    public function __construct(private PermissionService $permissions)
    {
    }

    /**
     * Permission-aware DMS search across folders and files.
     *
     * @param  array{
     *   query?: ?string,
     *   search_on?: string,
     *   folder_id?: ?string,
     *   uploader_id?: ?string,
     *   extension?: ?string,
     *   date_start?: ?string,
     *   date_end?: ?string,
     *   sort_by?: string,
     *   sort_dir?: string,
     * }  $filters
     * @return array{folders: Collection, files: Collection, total: int}
     */
    public function search(User $user, array $filters = []): array
    {
        $queryText = trim((string) ($filters['query'] ?? ''));
        $searchOn = (string) ($filters['search_on'] ?? 'all');
        $folderId = $filters['folder_id'] ?? null;
        $uploaderId = $filters['uploader_id'] ?? null;
        $extension = isset($filters['extension']) ? strtolower(ltrim(trim((string) $filters['extension']), '.')) : null;
        $dateStart = ! empty($filters['date_start']) ? Carbon::parse($filters['date_start'])->startOfDay() : null;
        $dateEnd = ! empty($filters['date_end']) ? Carbon::parse($filters['date_end'])->endOfDay() : null;
        $sortByInput = (string) ($filters['sort_by'] ?? 'created_at');
        $sortBy = in_array($sortByInput, ['name', 'created_at', 'updated_at'], true)
            ? $sortByInput
            : 'created_at';
        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        $folders = collect();
        if (! in_array($searchOn, ['file_name', 'content', 'ocr'], true)) {
            $folderQuery = Folder::query();

            if ($queryText !== '') {
                $folderQuery->where(function ($q) use ($queryText, $searchOn) {
                    if ($searchOn === 'metadata') {
                        $q->whereHas('metadatas', function ($mq) use ($queryText) {
                            $mq->where('name', 'like', "%{$queryText}%")
                                ->orWhere('value', 'like', "%{$queryText}%");
                        });
                    } elseif ($searchOn === 'notes') {
                        $q->where('description', 'like', "%{$queryText}%");
                    } elseif ($searchOn === 'folder_name') {
                        $q->where('name', 'like', "%{$queryText}%");
                    } else {
                        $q->where('name', 'like', "%{$queryText}%")
                            ->orWhere('description', 'like', "%{$queryText}%");
                    }
                });
            }

            if ($folderId) {
                $folderQuery->where('parent_id', $folderId);
            }
            if ($uploaderId) {
                $folderQuery->where('created_by', $uploaderId);
            }
            if ($dateStart && $dateEnd) {
                $folderQuery->whereBetween('created_at', [$dateStart, $dateEnd]);
            } elseif ($dateStart) {
                $folderQuery->where('created_at', '>=', $dateStart);
            } elseif ($dateEnd) {
                $folderQuery->where('created_at', '<=', $dateEnd);
            }

            $folderQuery->orderBy($sortBy, $sortDir);
            $folders = $this->permissions->filterVisibleFolders($folderQuery, $user)->get();
        }

        $files = collect();
        if ($searchOn !== 'folder_name') {
            $fileQuery = File::with(['attachment', 'folder', 'createdBy']);

            if ($queryText !== '') {
                $fileQuery->where(function ($q) use ($queryText, $searchOn) {
                    if ($searchOn === 'metadata') {
                        $q->whereHas('metadatas', function ($mq) use ($queryText) {
                            $mq->where('name', 'like', "%{$queryText}%")
                                ->orWhere('value', 'like', "%{$queryText}%");
                        });
                    } elseif ($searchOn === 'notes') {
                        $q->where('description', 'like', "%{$queryText}%");
                    } elseif ($searchOn === 'ocr' || $searchOn === 'content') {
                        $q->where('ocr_text', 'like', "%{$queryText}%");
                    } elseif ($searchOn === 'file_name') {
                        $q->where('name', 'like', "%{$queryText}%")
                            ->orWhere('document_number', 'like', "%{$queryText}%");
                    } else {
                        $q->where('name', 'like', "%{$queryText}%")
                            ->orWhere('document_number', 'like', "%{$queryText}%")
                            ->orWhere('description', 'like', "%{$queryText}%")
                            ->orWhere('ocr_text', 'like', "%{$queryText}%")
                            ->orWhereHas('metadatas', function ($mq) use ($queryText) {
                                $mq->where('name', 'like', "%{$queryText}%")
                                    ->orWhere('value', 'like', "%{$queryText}%");
                            });
                    }
                });
            }

            if ($folderId) {
                $fileQuery->where('folder_id', $folderId);
            }
            if ($uploaderId) {
                $fileQuery->where('created_by', $uploaderId);
            }
            if ($extension) {
                $fileQuery->whereHas('attachment', fn ($aq) => $aq->where('file_type', $extension));
            }
            if ($dateStart && $dateEnd) {
                $fileQuery->whereBetween('created_at', [$dateStart, $dateEnd]);
            } elseif ($dateStart) {
                $fileQuery->where('created_at', '>=', $dateStart);
            } elseif ($dateEnd) {
                $fileQuery->where('created_at', '<=', $dateEnd);
            }

            $fileQuery->orderBy($sortBy, $sortDir);
            $files = $this->permissions->filterVisibleFiles($fileQuery, $user)->get();
        }

        return [
            'folders' => $folders,
            'files' => $files,
            'total' => $folders->count() + $files->count(),
        ];
    }
}
