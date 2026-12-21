<?php

namespace App\Services;

use App\Models\FolderViewPreference;
use App\Models\Metadata;
use Illuminate\Support\Facades\Auth;

class ColumnPreferenceService
{
    public const DEFAULT_COLUMNS = [
        'name' => ['label' => 'Name', 'enabled' => true, 'locked' => true, 'kind' => 'builtin'],
        'document_number' => ['label' => 'Number', 'enabled' => true, 'kind' => 'builtin'],
        'owner' => ['label' => 'Owner', 'enabled' => false, 'kind' => 'builtin'],
        'size' => ['label' => 'Size', 'enabled' => false, 'kind' => 'builtin'],
        'file_type' => ['label' => 'Type', 'enabled' => false, 'kind' => 'builtin'],
        'tags' => ['label' => 'Tags', 'enabled' => false, 'kind' => 'builtin'],
        'updated_at' => ['label' => 'Last Modified', 'enabled' => true, 'kind' => 'builtin'],
        'due_date' => ['label' => 'Due Date', 'enabled' => false, 'kind' => 'builtin'],
        'status' => ['label' => 'Status', 'enabled' => false, 'kind' => 'builtin'],
    ];

    public function forFolder(?string $folderId): FolderViewPreference
    {
        $userId = (string) Auth::id();
        $pref = FolderViewPreference::firstOrCreate(
            ['user_id' => $userId, 'folder_id' => $folderId],
            [
                'view_mode' => 'list',
                'columns' => $this->defaultColumns($folderId),
                'sort' => ['by' => 'name', 'dir' => 'asc'],
                'per_page' => 25,
            ]
        );

        $cols = $pref->columns ?: $this->defaultColumns($folderId);
        // merge defaults / metadata columns
        foreach ($this->defaultColumns($folderId) as $key => $def) {
            if (!isset($cols[$key])) {
                $cols[$key] = $def;
            } else {
                $cols[$key] = array_merge($def, $cols[$key], ['label' => $def['label'], 'kind' => $def['kind'] ?? ($cols[$key]['kind'] ?? 'builtin')]);
                if (!empty($def['locked'])) $cols[$key]['locked'] = true;
            }
        }
        // remove stale metadata columns that no longer exist
        foreach ($cols as $key => $meta) {
            if (str_starts_with((string)$key, 'meta:') && !isset($this->metadataColumnDefs($folderId)[$key])) {
                unset($cols[$key]);
            }
        }
        if ($cols !== ($pref->columns ?: [])) {
            $pref->columns = $cols;
            $pref->save();
        }

        return $pref;
    }

    public function defaultColumns(?string $folderId = null): array
    {
        return self::DEFAULT_COLUMNS + $this->metadataColumnDefs($folderId);
    }

    public function metadataColumnDefs(?string $folderId = null): array
    {
        $defs = Metadata::whereNull('file_id')
            ->where(function ($q) use ($folderId) {
                $q->where('scope_type', 'global')->orWhereNull('scope_type');
                if ($folderId) {
                    $q->orWhere(function ($fq) use ($folderId) {
                        $fq->where('scope_type', 'folder')->where(function ($s) use ($folderId) {
                            $s->where('folder_id', $folderId)->orWhere('scope_value', $folderId);
                        });
                    });
                }
            })
            ->orderBy('name')->get();

        $cols = [];
        foreach ($defs as $def) {
            $cols['meta:'.$def->id] = [
                'label' => $def->name,
                'enabled' => false,
                'kind' => 'metadata',
                'metadata_id' => $def->id,
            ];
        }
        return $cols;
    }

    public function enabledColumns(FolderViewPreference $pref): array
    {
        $cols = $pref->columns ?: $this->defaultColumns($pref->folder_id);
        $enabled = [];
        foreach ($cols as $key => $meta) {
            if (!empty($meta['enabled']) || !empty($meta['locked'])) {
                $enabled[$key] = $meta;
            }
        }
        if (isset($enabled['name'])) {
            $name = ['name' => $enabled['name']];
            unset($enabled['name']);
            $enabled = $name + $enabled;
        }
        return $enabled;
    }

    public function save(FolderViewPreference $pref, array $data): FolderViewPreference
    {
        $columns = $this->defaultColumns($pref->folder_id);
        // preserve existing meta columns selection keys passed as enabled_columns
        foreach ($columns as $key => &$meta) {
            if (!empty($meta['locked'])) {
                $meta['enabled'] = true;
                continue;
            }
            $meta['enabled'] = in_array($key, $data['enabled_columns'] ?? [], true);
        }
        unset($meta);

        $pref->fill([
            'view_mode' => in_array(($data['view_mode'] ?? 'list'), ['list', 'grid'], true) ? $data['view_mode'] : 'list',
            'columns' => $columns,
            'sort' => [
                'by' => in_array(($data['sort_by'] ?? 'name'), ['name', 'updated_at', 'created_at', 'document_number', 'due_date'], true) ? $data['sort_by'] : 'name',
                'dir' => ($data['sort_dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc',
            ],
            'per_page' => in_array((int)($data['per_page'] ?? 25), [25, 50, 100], true) ? (int)$data['per_page'] : 25,
        ]);
        $pref->save();

        return $pref;
    }
}
