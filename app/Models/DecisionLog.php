<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Enums\DecisionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'correction_request_id',
    'school_id',
    'requested_by',
    'decided_by',
    'old_status',
    'proposed_status',
    'final_status',
    'decision',
    'reason',
    'created_at',
])]
class DecisionLog extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Decision logs are immutable audit records and cannot be updated.');
        });

        static::deleting(function (): void {
            throw new LogicException('Decision logs are immutable audit records and cannot be deleted.');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_status' => AttendanceStatus::class,
            'proposed_status' => AttendanceStatus::class,
            'final_status' => AttendanceStatus::class,
            'decision' => DecisionType::class,
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<CorrectionRequest, $this>
     */
    public function correctionRequest(): BelongsTo
    {
        return $this->belongsTo(CorrectionRequest::class);
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * @param  Builder<DecisionLog>  $query
     * @return Builder<DecisionLog>
     */
    public function scopeForSchool(Builder $query, int $schoolId): Builder
    {
        return $query->where('school_id', $schoolId);
    }
}
