<?php

namespace App\Policies;

use App\Models\PollResponse;
use App\Models\User;

class PollResponsePolicy
{
    /** Пометить прохождение «исключённым» / снять отметку */
    public function exclude(User $user, PollResponse $response): bool
    {
        return $user->isAdmin();
    }
}
