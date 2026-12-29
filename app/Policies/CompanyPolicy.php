<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Company $company): bool
    {
        return $company->is_verified
            || $user->role === 'admin'
            || (int) $company->owner_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['employer', 'admin'], true);
    }

    public function update(User $user, Company $company): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'employer' && (int) $company->owner_id === (int) $user->id);
    }

    public function delete(User $user, Company $company): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'employer' && (int) $company->owner_id === (int) $user->id);
    }
}
