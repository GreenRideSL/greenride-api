<?php

namespace App\Policies;

use App\Models\Goal;
use App\Models\User;

class GoalPolicy
{
    public function viewAny(User $user): bool { return $user->id > 0; }
    public function view(User $user, Goal $goal): bool { return $goal->user_id === $user->id || $user->isAdmin(); }
    public function create(User $user): bool { return $user->id > 0; }
    public function update(User $user, Goal $goal): bool { return $goal->user_id === $user->id; }
    public function delete(User $user, Goal $goal): bool { return $goal->user_id === $user->id; }
}
