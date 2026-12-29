<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['candidate', 'employer', 'admin'], true);
    }

    public function view(User $user, Application $application): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'candidate') {
            return (int) $application->candidate?->user_id === (int) $user->id;
        }

        if ($user->role === 'employer') {
            return (int) $application->opportunity?->company?->owner_id === (int) $user->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->role === 'candidate';
    }

    public function updateStatus(User $user, Application $application): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'employer' && (int) $application->opportunity?->company?->owner_id === (int) $user->id);
    }
}