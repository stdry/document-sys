<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class File extends Model
{
    use HasUuids, SoftDeletes;

    public $fillable = [
        'name',
        'document_number',
        'folder_id',
        'current_attachment_id',
        'description',
        'status',
        'ocr_status',
        'ocr_text',
        'ocr_indexed_at',
        'ocr_error',
        'lock_status',
        'locked_by',
        'locked_at',
        'created_by',
        'custom_fields',
        'verified_at',
        'verified_by',
        'date',
        'due_date',
        'active_until',
    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    // protected $casts = [
    //     'name' => 'string',
    //     'description' => 'string',
    //     'status' => 'string',
    //     'lock_status' => 'string',
    //     'created_by' => 'integer',
    //     'verified_by' => 'integer',
    //     'custom_fields' => 'array'
    // ];

    /**
     * Validation rules
     *
     * @var array
     */
    public static $rules = [
        'name' => 'required',
        'description' => 'nullable',
        'tags' => 'required',
        'custom_fields' => 'nullable'
    ];

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     **/
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     **/
    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by', 'id');
    }

    public function lockedBy()
    {
        return $this->belongsTo(User::class, 'locked_by', 'id');
    }

    public function folder()
    {
        return $this->belongsTo(Folder::class, 'folder_id');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'files_tags', 'file_id', 'tag_id');
    }

    public function getIsVerifiedAttribute()
    {
        return !empty($this->verified_by) && !empty($this->verified_at) && $this->status == config('constants.STATUS.APPROVED');
    }

    public function attachment()
    {
        if ($this->current_attachment_id) {
            return $this->hasOne(Attachment::class, 'id', 'current_attachment_id');
        }

        return $this->hasOne(Attachment::class, 'file_id', 'id')
            ->orderByDesc('is_current')
            ->orderByDesc('version_number')
            ->latest();
    }

    public function currentAttachment()
    {
        return $this->belongsTo(Attachment::class, 'current_attachment_id', 'id');
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class, 'file_id', 'id')
            ->orderByDesc('version_number')
            ->orderByDesc('updated_at');
    }

    public function activities()
    {
        return $this->hasMany(Activity::class, 'file_id', 'id')
            ->orderByDesc('id');
    }

    public function metadatas()
    {
        return $this->hasMany(Metadata::class, 'file_id', 'id')
            ->orderByDesc('created_at');
    }

    public function shares()
    {
        return $this->hasMany(FileShare::class, 'file_id', 'id');
    }

    public function workflowInstances()
    {
        return $this->hasMany(WorkflowInstance::class, 'file_id', 'id')->latest();
    }

    public function latestWorkflowInstance()
    {
        // Avoid latestOfMany() here: PostgreSQL cannot MAX(uuid) when the UUID PK is used as tie-breaker.
        return $this->hasOne(WorkflowInstance::class, 'file_id', 'id')->orderByDesc('created_at');
    }

    // public function related_documents()
    // {
    //     return $this->hasMany(RelatedDocument::class, 'parent_id', 'id')
    //         ->orderByDesc('created_at');
    // }

    // public function reminders()
    // {
    //     return $this->hasMany(DocumentReminder::class, 'document_id', 'id')
    //         ->orderByDesc('created_at');
    // }

    public function newActivity($id, $activity)
    {
        Activity::create([
            'activity' => $activity,
            // 'activity' => "" . $file_name . " uploaded to " . $folder_name . ' : <a href="' . route('file.index') . '?uuid=' . $id . '">' . $file_name . "</a>",
            'created_by' => Auth::id(),
            'file_id' => $id,
        ]);
    }
}
