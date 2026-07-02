<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApprovalRequest extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'workspace_id',
        'source_type',
        'source_id',
        'title',
        'description',
        'reviewer_user_ids',
        'status',
        'requested_by_user_id',
        'decision',
        'decision_comment',
        'decision_reason',
        'decision_made_by_user_id',
        'decision_made_at',
        'idempotency_key',
    ];

    protected $casts = [
        'reviewer_user_ids' => 'array',
        'decision_made_at' => 'datetime',
    ];

    public function events(): HasMany
    {
        return $this->hasMany(ApprovalRequestEvent::class);
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'workspace_id' => $this->workspace_id,
            'source_type' => $this->source_type,
            'source_id' => $this->source_id,
            'title' => $this->title,
            'description' => $this->description,
            'reviewer_user_ids' => $this->reviewer_user_ids,
            'status' => $this->status,
            'requested_by_user_id' => $this->requested_by_user_id,
            'decision' => $this->decision,
            'decision_comment' => $this->decision_comment,
            'decision_reason' => $this->decision_reason,
            'decision_made_by_user_id' => $this->decision_made_by_user_id,
            'decision_made_at' => $this->decision_made_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
