<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Model;

/**
 * Централизованный журнал: трейт подписывается на события модели,
 * поэтому в контроллерах нет ни одной строки логирования.
 * Пишется только если действие выполняет авторизованный сотрудник —
 * анонимные прохождения опроса в журнал не попадают.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $model) {
            self::writeAudit('created', $model, null, $model->auditFilter($model->getAttributes()));
        });

        static::updated(function (Model $model) {
            $new = $model->auditFilter($model->getChanges());
            if ($new === []) {
                return;
            }
            $old = array_intersect_key($model->getRawOriginal(), $new);
            self::writeAudit('updated', $model, $old, $new);
        });

        static::deleted(function (Model $model) {
            self::writeAudit('deleted', $model, $model->auditFilter($model->getRawOriginal()), null);
        });
    }

    /** Убираем служебные и секретные поля */
    public function auditFilter(array $values): array
    {
        $hidden = array_merge(['created_at', 'updated_at', 'password', 'remember_token', 'token_hash'], $this->auditExclude ?? []);

        return array_diff_key($values, array_flip($hidden));
    }

    private static function writeAudit(string $action, Model $model, ?array $old, ?array $new): void
    {
        $actor = Auth::user();
        if ($actor === null) {
            return;
        }

        AuditLog::create([
            'user_id' => $actor->id,
            'action' => $action,
            'entity_type' => class_basename($model),
            'entity_id' => $model->getKey(),
            'ip_address' => request()->ip(),
            'old_values' => $old,
            'new_values' => $new,
        ]);
    }
}
