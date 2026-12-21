<?php

namespace App\Services;

use App\Models\Folder;
use App\Models\FolderMetadata;
use App\Models\Metadata;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class MetadataService
{
    public function rulesFor(Metadata $definition): array
    {
        $rules = [$definition->is_required ? 'required' : 'nullable'];

        switch (strtolower((string) ($definition->field_type ?: $definition->data_type ?: 'text'))) {
            case 'number':
                $rules[] = 'numeric';
                break;
            case 'date':
                $rules[] = 'date';
                break;
            case 'boolean':
                $rules[] = 'boolean';
                break;
            case 'dropdown':
                $options = $definition->option_list;
                if (! empty($options)) {
                    $rules[] = 'in:' . implode(',', $options);
                }
                break;
            default:
                $rules[] = 'string';
                $rules[] = 'max:2000';
                break;
        }

        return $rules;
    }

    /**
     * @throws ValidationException
     */
    public function validateValue(Metadata $definition, mixed $value): mixed
    {
        // Normalize boolean-like inputs from forms
        $type = strtolower((string) ($definition->field_type ?: $definition->data_type ?: 'text'));
        if ($type === 'boolean') {
            if ($value === '1' || $value === 1 || $value === 'true' || $value === true || $value === 'on') $value = true;
            if ($value === '0' || $value === 0 || $value === 'false' || $value === false || $value === 'off' || $value === '' || $value === null) {
                $value = $value === null ? null : false;
            }
        }
        if ($type !== 'boolean' && $value === '') {
            $value = null;
        }

        $validator = Validator::make(
            ['value' => $value],
            ['value' => $this->rulesFor($definition)],
            [],
            ['value' => $definition->name ?: 'Metadata value']
        );

        return $validator->validate()['value'] ?? null;
    }

    /**
     * Definitions applicable to a folder context.
     * Priority/addition model:
     * - Global definitions (scope_type global/null) always apply.
     * - Folder-scoped definitions assigned via folder_metadata (including inherited from ancestors).
     * - Legacy folder scope_type definitions for the folder/ancestors also apply.
     * - File-type scoped definitions apply when extension provided.
     */
    public function definitionsFor(?string $folderId = null, ?string $extension = null): Collection
    {
        $folderIds = $this->folderLineageIds($folderId);

        $assignedIds = collect();
        $folderOverrides = collect(); // metadata_id => FolderMetadata (closest wins)
        if (!empty($folderIds)) {
            $assignments = FolderMetadata::with('metadata')
                ->whereIn('folder_id', $folderIds)
                ->get();

            // closest folder first in lineage
            foreach ($folderIds as $fid) {
                foreach ($assignments->where('folder_id', $fid) as $a) {
                    if (!$folderOverrides->has($a->metadata_id)) {
                        $folderOverrides->put($a->metadata_id, $a);
                    }
                }
            }

            // Include inherited assignments from ancestors (inherit_to_children)
            foreach ($assignments as $a) {
                $isSame = (string)$a->folder_id === (string)$folderId;
                if ($isSame || $a->inherit_to_children) {
                    $assignedIds->push($a->metadata_id);
                }
            }
            $assignedIds = $assignedIds->unique()->values();
        }

        $defs = Metadata::whereNull('file_id')
            ->where(function ($q) use ($folderIds, $extension, $assignedIds) {
                $q->where('scope_type', 'global')
                    ->orWhereNull('scope_type');

                if ($assignedIds->isNotEmpty()) {
                    $q->orWhereIn('id', $assignedIds->all());
                }

                if (!empty($folderIds)) {
                    $q->orWhere(function ($fq) use ($folderIds) {
                        $fq->where('scope_type', 'folder')
                            ->where(function ($sub) use ($folderIds) {
                                $sub->whereIn('folder_id', $folderIds)
                                    ->orWhereIn('scope_value', $folderIds);
                            });
                    });
                }

                if ($extension) {
                    $ext = strtolower($extension);
                    $q->orWhere(function ($eq) use ($ext) {
                        $eq->where('scope_type', 'file_type')
                            ->where('scope_value', $ext);
                    });
                }
            })
            ->orderBy('name')
            ->get();

        // Apply per-folder overrides (required/sort) from assignment
        return $defs->map(function (Metadata $m) use ($folderOverrides) {
            $a = $folderOverrides->get($m->id);
            if ($a) {
                $m->setAttribute('is_required_effective', (bool) $a->is_required || (bool) $m->is_required);
                $m->setAttribute('folder_sort_order', (int) $a->sort_order);
                $m->setAttribute('folder_assignment_id', $a->id);
            } else {
                $m->setAttribute('is_required_effective', (bool) $m->is_required);
                $m->setAttribute('folder_sort_order', 9999);
                $m->setAttribute('folder_assignment_id', null);
            }
            return $m;
        })->sortBy(function ($m) {
            return sprintf('%04d-%s', (int)$m->getAttribute('folder_sort_order'), strtolower((string)$m->name));
        })->values();
    }

    public function folderLineageIds(?string $folderId): array
    {
        if (!$folderId) return [];
        $folder = Folder::find($folderId);
        if (!$folder) return [$folderId];
        // joinAncestors() returns [self, parent, ..., root]
        return $folder->joinAncestors()->pluck('id')->map(fn($id) => (string)$id)->all();
    }
}
