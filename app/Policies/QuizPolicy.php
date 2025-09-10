<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Quiz;

class QuizPolicy
{
    public function manage(User $user): bool
    {
        return in_array($user->role, ['teacher','admin'], true);
    }
}
