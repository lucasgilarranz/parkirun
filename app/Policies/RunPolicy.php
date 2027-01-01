<?php

namespace App\Policies;

use App\Models\Run;
use App\Models\User;

class RunPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_admin === true;
    }

    public function view(User $user, Run $record): bool
    {
        return $user->is_admin === true || $record->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Run $record): bool
    {
        return $user->is_admin === true || $record->user_id === $user->id;
    }

    public function delete(User $user, Run $record): bool
    {
        return $user->is_admin === true || $record->user_id === $user->id;
    }

    public function deleteAny(User $user): bool
    {
        return $user->is_admin === true;
    }
}
