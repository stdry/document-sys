<?php

namespace App\Services;

use App\Models\Metadata;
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
        $validator = Validator::make(
            ['value' => $value],
            ['value' => $this->rulesFor($definition)],
            [],
            ['value' => $definition->name ?: 'Metadata value']
        );

        return $validator->validate()['value'] ?? null;
    }

    public function definitionsFor(?string $folderId = null, ?string $extension = null)
    {
        return Metadata::whereNull('file_id')
            ->where(function ($q) use ($folderId, $extension) {
                $q->where('scope_type', 'global')
                    ->orWhereNull('scope_type');

                if ($folderId) {
                    $q->orWhere(function ($fq) use ($folderId) {
                        $fq->where('scope_type', 'folder')
                            ->where(function ($sub) use ($folderId) {
                                $sub->where('folder_id', $folderId)
                                    ->orWhere('scope_value', $folderId);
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
    }
}
