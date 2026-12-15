<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;

class AttendancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isTeacher() || $user->isPrincipal();
    }

    public function view(User $user, Attendance $attendance): bool
    {
        if (! $user->belongsToSchool((int) $attendance->school_id)) {
            return false;
        }

        if ($user->isPrincipal()) {
            return true;
        }

        return $user->isAssignedToClass((int) $attendance->class_id);
    }

    public function requestCorrection(User $user, Attendance $attendance): bool
    {
        if (! $user->isTeacher()) {
            return false;
        }

        if (! $user->belongsToSchool((int) $attendance->school_id)) {
            return false;
        }

        return $user->isAssignedToClass((int) $attendance->class_id);
    }
}
