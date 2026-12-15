<?php

namespace App\Policies;

use App\Models\CorrectionRequest;
use App\Models\User;

class CorrectionRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isTeacher() || $user->isPrincipal();
    }

    public function view(User $user, CorrectionRequest $correctionRequest): bool
    {
        if (! $user->belongsToSchool((int) $correctionRequest->school_id)) {
            return false;
        }

        if ($user->isPrincipal()) {
            return true;
        }

        return (int) $correctionRequest->teacher_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isTeacher();
    }

    public function decide(User $user, CorrectionRequest $correctionRequest): bool
    {
        return $user->isPrincipal()
            && $user->belongsToSchool((int) $correctionRequest->school_id);
    }
}
