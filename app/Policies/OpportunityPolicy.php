<?php

namespace App\Policies;

use App\Models\Opportunity;
use App\Models\User;

class OpportunityPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Opportunity $opportunity): bool
    {
        if ($opportunity->status === 'active') {
            return true;
        }

        return $user->role === 'admin'
            || ($user->role === 'employer' && (int) $opportunity->company?->owner_id === (int) $user->id);
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['employer', 'admin'], true);
    }

    public function update(User $user, Opportunity $opportunity): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'employer' && (int) $opportunity->company?->owner_id === (int) $user->id);
    }

    public function delete(User $user, Opportunity $opportunity): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'employer' && (int) $opportunity->company?->owner_id === (int) $user->id);
    }
}