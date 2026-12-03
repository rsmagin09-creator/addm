<?php

namespace App\Policies;

use App\Models\User;

class AuditLogPolicy
{
    /** Журнал смотрят администратор и аналитик; изменять/удалять записи не может никто */
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }
}
