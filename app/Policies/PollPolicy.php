<?php

namespace App\Policies;

use App\Models\Poll;
use App\Models\User;

/**
 * Права проверяются на сервере: маршруты подключают политику через ->can(...),
 * поэтому прямой запрос аналитика к изменяющему маршруту получает 403.
 */
class PollPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Poll $poll): bool
    {
        return $user->isStaff();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Poll $poll): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Poll $poll): bool
    {
        return $user->isAdmin();
    }

    public function copy(User $user, Poll $poll): bool
    {
        return $user->isAdmin();
    }

    public function changeStatus(User $user, Poll $poll): bool
    {
        return $user->isAdmin();
    }

    public function manageLinks(User $user, Poll $poll): bool
    {
        return $user->isAdmin();
    }
}
