<?php

namespace App\Support;

use Illuminate\Contracts\Database\Query\Builder;

/**
 * Фильтры прохождений: ссылка, период «с — по» включительно (границы — в поясе варианта),
 * «только подозрительные». Общие для списка ответов, CSV-экспорта и статистики.
 */
class ResponseFilters
{
    public function __construct(
        public readonly ?int $linkId = null,
        public readonly ?string $dateFrom = null,
        public readonly ?string $dateTo = null,
        public readonly bool $suspiciousOnly = false,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            isset($data['link_id']) && $data['link_id'] !== '' ? (int) $data['link_id'] : null,
            $data['date_from'] ?? null ?: null,
            $data['date_to'] ?? null ?: null,
            ! empty($data['suspicious']),
        );
    }

    /** @param  string  $table  префикс таблицы responses в запросе, например "r." */
    public function apply(Builder $query, string $table = ''): Builder
    {
        if ($this->linkId !== null) {
            $query->where($table . 'short_link_id', $this->linkId);
        }
        if ($this->dateFrom !== null) {
            $query->where($table . 'submitted_at', '>=', LocalTime::dayStartUtc($this->dateFrom));
        }
        if ($this->dateTo !== null) {
            $query->where($table . 'submitted_at', '<=', LocalTime::dayEndUtc($this->dateTo));
        }
        if ($this->suspiciousOnly) {
            $query->where($table . 'is_suspicious', true);
        }

        return $query;
    }

    public function toQuery(): array
    {
        return array_filter([
            'link_id' => $this->linkId,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'suspicious' => $this->suspiciousOnly ? 1 : null,
        ], fn ($v) => $v !== null);
    }
}
