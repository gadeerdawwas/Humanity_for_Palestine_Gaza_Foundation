<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Reads config/tables.php and converts values between the database and JSON.
 */
class TableSchema
{
    public static function get(string $table): ?array
    {
        $def = config("tables.$table");

        return is_array($def) ? $def : null;
    }

    public static function columns(string $table): array
    {
        return self::get($table)['columns'] ?? [];
    }

    public static function hasColumn(string $table, string $column): bool
    {
        return array_key_exists($column, self::columns($table));
    }

    /** Value coming from the website, ready to store. */
    public static function toDb(string $type, mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'int' => $value === '' ? null : (int) $value,
            'float' => $value === '' ? null : (float) $value,
            'bool' => self::toBool($value),
            'date' => $value === '' ? null : Carbon::parse($value)->toDateString(),
            'datetime' => $value === '' ? null : Carbon::parse($value)->utc()->format('Y-m-d H:i:s'),
            default => is_scalar($value) ? (string) $value : json_encode($value),
        };
    }

    /** Value read from the database, shaped the way the website expects. */
    public static function fromDb(string $type, mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'int' => (int) $value,
            'float' => (float) $value,
            'bool' => (bool) $value,
            'date' => Carbon::parse($value)->toDateString(),
            'datetime' => Carbon::parse($value, 'UTC')->toIso8601String(),
            default => $value,
        };
    }

    public static function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower((string) $value), ['1', 'true', 't', 'yes', 'on'], true);
    }

    /** Shape one database row for the website. */
    public static function formatRow(string $table, object|array $row, ?array $only = null): array
    {
        $row = (array) $row;
        $out = [];

        foreach (self::columns($table) as $column => $type) {
            if ($only !== null && ! in_array($column, $only, true)) {
                continue;
            }
            if (array_key_exists($column, $row)) {
                $out[$column] = self::fromDb($type, $row[$column]);
            }
        }

        return $out;
    }
}
