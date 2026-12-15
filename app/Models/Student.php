<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['school_id', 'class_id', 'admission_number', 'name', 'parent_name', 'parent_phone'])]
class Student extends Model
{
    use HasFactory;

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    /**
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * @return HasMany<CorrectionRequest, $this>
     */
    public function correctionRequests(): HasMany
    {
        return $this->hasMany(CorrectionRequest::class);
    }

    /**
     * @return HasMany<StudentMark, $this>
     */
    public function marks(): HasMany
    {
        return $this->hasMany(StudentMark::class);
    }

    /**
     * @return HasMany<AiOutreachLog, $this>
     */
    public function outreachLogs(): HasMany
    {
        return $this->hasMany(AiOutreachLog::class);
    }

    public function averageMarksPercentage(): float
    {
        $marks = $this->relationLoaded('marks') ? $this->marks : $this->marks()->get();
        if ($marks->isEmpty()) {
            return 0.0;
        }

        $obtained = $marks->sum('marks_obtained');
        $max = $marks->sum('max_marks');

        return $max > 0 ? round(($obtained / $max) * 100, 1) : 0.0;
    }

    /**
     * @param  Builder<Student>  $query
     * @return Builder<Student>
     */
    public function scopeForSchool(Builder $query, int $schoolId): Builder
    {
        return $query->where('school_id', $schoolId);
    }
}
