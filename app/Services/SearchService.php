<?php

namespace App\Services;

use App\Models\File;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class SearchService
{
    public function __construct(private PermissionService $permissions)
    {
    }

    /**
     * @return array{files:Collection,folders:Collection,total:int}
     */
    public function search(User $user, array $filters): array
    {
        $query = trim((string) ($filters['query'] ?? ''));
        $scope = (string) ($filters['search_on'] ?? 'all');
        $folderId = $filters['folder_id'] ?? null;
        $uploaderId = $filters['uploader_id'] ?? null;
        $extension = strtolower(trim((string) ($filters['extension'] ?? '')));
        $dateStart = $filters['date_start'] ?? null;
        $dateEnd = $filters['date_end'] ?? null;
        $sortBy = in_array(($filters['sort_by'] ?? 'created_at'), ['name', 'created_at', 'updated_at'], true)
            ? $filters['sort_by']
            : 'created_at';
        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        $filesQuery = File::query()->with(['attachment', 'folder', 'createdBy'])->whereNull('deleted_at');
        $foldersQuery = Folder::query()->with(['createdBy'])->whereNull('deleted_at');

        $filesQuery = $this->permissions->filterVisibleFiles($filesQuery, $user);
        $foldersQuery = $this->permissions->filterVisibleFolders($foldersQuery, $user);

        if ($folderId) {
            $filesQuery->where('folder_id', $folderId);
            $foldersQuery->where(function ($q) use ($folderId) {
                $q->where('id', $folderId)->orWhere('parent_id', $folderId);
            });
        }

        if ($uploaderId) {
            $filesQuery->where('created_by', $uploaderId);
            $foldersQuery->where('created_by', $uploaderId);
        }

        if ($extension !== '') {
            $filesQuery->whereHas('attachment', function ($q) use ($extension) {
                $q->whereRaw('LOWER(file_type) = ?', [$extension]);
            });
        }

        if ($dateStart) {
            $filesQuery->whereDate('created_at', '>=', Carbon::parse($dateStart)->toDateString());
            $foldersQuery->whereDate('created_at', '>=', Carbon::parse($dateStart)->toDateString());
        }
        if ($dateEnd) {
            $filesQuery->whereDate('created_at', '<=', Carbon::parse($dateEnd)->toDateString());
            $foldersQuery->whereDate('created_at', '<=', Carbon::parse($dateEnd)->toDateString());
        }

        $this->applyTextSearch($filesQuery, $foldersQuery, $query, $scope);

        $files = collect();
        $folders = collect();

        if ($scope !== 'folder_name') {
            $files = $filesQuery->orderBy($sortBy, $sortDir)->limit(100)->get();
        }
        if ($scope !== 'file_name' && $scope !== 'content' && $scope !== 'ocr') {
            $folders = $foldersQuery->orderBy($sortBy, $sortDir)->limit(100)->get();
        }

        return [
            'files' => $files,
            'folders' => $folders,
            'total' => $files->count() + $folders->count(),
        ];
    }

    private function applyTextSearch($filesQuery, $foldersQuery, string $query, string $scope): void
    {
        if ($query === '') {
            return;
        }

        $like = '%' . mb_strtolower(str_replace(['%', '_'], ['\%', '\_'], $query)) . '%';

        $fileMatcher = function ($q) use ($like, $scope) {
            $q->where(function ($inner) use ($like, $scope) {
                if (in_array($scope, ['all', 'file_name'], true)) {
                    $inner->orWhereRaw('LOWER(name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$like]);
                }
                if (in_array($scope, ['all', 'notes'], true)) {
                    $inner->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$like]);
                }
                if (in_array($scope, ['all', 'metadata'], true)) {
                    $inner->orWhereHas('metadatas', function ($m) use ($like) {
                        $m->whereRaw('LOWER(name) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(COALESCE(value, \'\')) LIKE ?', [$like]);
                    });
                }
                if ($scope === 'content' || $scope === 'ocr') {
                    $inner->orWhereRaw('LOWER(name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(ocr_text, \'\')) LIKE ?', [$like])
                        ->orWhereHas('metadatas', function ($m) use ($like) {
                            $m->whereRaw('LOWER(name) LIKE ?', [$like])
                                ->orWhereRaw('LOWER(COALESCE(value, \'\')) LIKE ?', [$like]);
                        });
                }
            });
        };

        $folderMatcher = function ($q) use ($like, $scope) {
            $q->where(function ($inner) use ($like, $scope) {
                if (in_array($scope, ['all', 'folder_name'], true)) {
                    $inner->orWhereRaw('LOWER(name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$like]);
                }
                if ($scope === 'notes') {
                    $inner->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$like]);
                }
                if (in_array($scope, ['all', 'metadata'], true)) {
                    $inner->orWhereHas('metadatas', function ($m) use ($like) {
                        $m->whereRaw('LOWER(name) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(COALESCE(value, \'\')) LIKE ?', [$like]);
                    });
                }
            });
        };

        $filesQuery->where($fileMatcher);
        $foldersQuery->where($folderMatcher);
    }
}
