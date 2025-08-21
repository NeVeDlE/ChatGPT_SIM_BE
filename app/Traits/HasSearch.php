<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait HasSearch
{
    /**
     *
     * @param Builder $query
     * @param string|null $search
     * @param string|null $searchJoin
     * @return Builder
     */
    public function scopeApplySearch(Builder $query, ?string $search, string $searchJoin = null): Builder
    {
        $searchJoin = $searchJoin ?: 'and';
        $searchable = $this::$searchable ?? [];
        if (!$search) {
            return $query;
        }
        $conditions = explode(';', $search);
        $method = strtolower($searchJoin) === 'or' ? 'orWhere' : 'where';
        foreach ($conditions as $condition) {
            [$field, $value] = explode(':', $condition) + [null, null];
            if (!$field || $value === null) {
                continue;
            }
            if ($this->endsWith($field, '_from')) {
                $baseField = substr($field, 0, -5);
                $query->{$method}($baseField, '>=', $value);
                continue;
            }
            if ($this->endsWith($field, '_to')) {
                $baseField = substr($field, 0, -3);
                $query->{$method}($baseField, '<=', $value);
                continue;
            }
            $operator = $searchable[$field] ?? null;
            if (!$operator) {
                continue;
            }
            if (str_contains($field, '.')) {
                [$relation, $relationField] = explode('.', $field, 2);
                $query->{$method . 'Has'}($relation, function ($q) use ($relationField, $value, $operator) {
                    if ($operator === 'like') {
                        $q->where($relationField, 'LIKE', '%' . $value . '%');
                    } elseif ($operator === '!=') {
                        $q->where($relationField, '!=', $value);
                    } else {
                        $q->where($relationField, $operator, $value);
                    }
                });
            } else {
                if ($operator === 'like') {
                    $query->{$method}($field, 'LIKE', '%' . $value . '%');
                } elseif ($operator === '!=') {
                    $query->{$method}($field, '!=', $value);
                } else {
                    $query->{$method}($field, $operator, $value);
                }
            }
        }

        return $query;
    }

    /**
     * @param string $haystack
     * @param string $needle
     * @return bool
     */
    protected function endsWith(string $haystack, string $needle): bool
    {
        return substr($haystack, -strlen($needle)) === $needle;
    }
}
