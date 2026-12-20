<?php

namespace App\Services;

use App\Models\DocumentNumberingRule;
use App\Models\File;
use Illuminate\Support\Facades\DB;

class DocumentNumberingService
{
    public function generateForFile(File $file, ?string $extension = null): ?string
    {
        $ext = $extension ? strtolower($extension) : strtolower((string) pathinfo((string) $file->name, PATHINFO_EXTENSION));

        return DB::transaction(function () use ($file, $ext) {
            $rule = DocumentNumberingRule::where('is_active', true)
                ->where(function ($q) use ($file, $ext) {
                    if ($file->folder_id) {
                        $q->where('folder_id', $file->folder_id);
                    }
                    if ($ext) {
                        $q->orWhere('file_type', $ext);
                    }
                    $q->orWhere(function ($g) {
                        $g->whereNull('folder_id')->whereNull('file_type');
                    });
                })
                ->orderByRaw('CASE WHEN folder_id IS NOT NULL THEN 0 WHEN file_type IS NOT NULL THEN 1 ELSE 2 END')
                ->lockForUpdate()
                ->first();

            if (! $rule) {
                return null;
            }

            $counter = str_pad((string) $rule->next_counter, (int) ($rule->padding ?: 4), '0', STR_PAD_LEFT);
            $sep = $rule->separator ?: '-';
            $parts = array_filter([
                $rule->prefix,
                $rule->date_format ? now()->format($rule->date_format) : null,
                $counter,
            ]);

            $number = implode($sep, $parts);
            $rule->increment('next_counter');

            $file->forceFill(['document_number' => $number])->save();

            return $number;
        });
    }
}
