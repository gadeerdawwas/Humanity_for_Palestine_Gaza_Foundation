<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\TableSchema;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * One generic endpoint per table, used by src/lib/supabase.ts in the React site.
 *
 * GET    /api/db/{table}   read rows   (select, eq[col], in[col], order, limit, offset, count, head)
 * POST   /api/db/{table}   add rows    (rows[], on_conflict, returning)
 * PATCH  /api/db/{table}   change rows (values, eq[col], in[col], returning)
 * DELETE /api/db/{table}   delete rows (eq[col], in[col])
 *
 * Filter values are sent JSON-encoded so true/false and numbers keep their type.
 */
class TableController extends Controller
{
    public function index(Request $request, string $table): JsonResponse
    {
        $def = $this->definition($table);

        if ($def['read'] !== 'public' && ! $this->isAdmin()) {
            return $this->error('Not allowed', 401);
        }

        $query = DB::table($table);

        if ($bad = $this->applyFilters($request, $table, $query)) {
            return $bad;
        }

        $count = null;
        if ($request->query('count') === 'exact') {
            $count = (clone $query)->count();
        }

        if ($request->boolean('head')) {
            return response()->json(['data' => null, 'count' => $count]);
        }

        foreach ($this->parseOrder($request->query('order')) as [$column, $direction]) {
            if (! TableSchema::hasColumn($table, $column)) {
                return $this->error("Unknown column: $column", 400);
            }
            $query->orderBy($column, $direction);
        }

        if ($request->filled('limit')) {
            $query->limit(min((int) $request->query('limit'), 1000));
        }
        if ($request->filled('offset')) {
            $query->offset(max((int) $request->query('offset'), 0));
            if (! $request->filled('limit')) {
                $query->limit(1000);
            }
        }

        $only = $this->parseSelect($request->query('select'), $table);
        if ($only instanceof JsonResponse) {
            return $only;
        }

        $rows = $query->get()->map(fn ($row) => TableSchema::formatRow($table, $row, $only));

        return response()->json(['data' => $rows, 'count' => $count]);
    }

    public function store(Request $request, string $table): JsonResponse
    {
        $def = $this->definition($table);
        $admin = $this->isAdmin();

        if (($def['writable'] ?? true) === false) {
            return $this->error('Not allowed', 403);
        }
        if ($def['insert'] !== 'public' && ! $admin) {
            return $this->error('Not allowed', 401);
        }

        $rows = $request->input('rows');
        if (! is_array($rows) || $rows === []) {
            return $this->error('Nothing to save', 422);
        }
        if (array_is_list($rows) === false) {
            $rows = [$rows];
        }
        if (count($rows) > 500) {
            return $this->error('Too many rows', 422);
        }

        // Visitors (not admins) may only fill a few columns, e.g. the contact form.
        $allowed = $admin ? null : ($def['public_insert_columns'] ?? []);
        $conflict = $request->input('on_conflict');

        if ($conflict !== null && (! $admin || ! TableSchema::hasColumn($table, $conflict))) {
            return $this->error('Not allowed', 403);
        }

        $ids = [];

        try {
            DB::transaction(function () use ($rows, $table, $allowed, $conflict, &$ids) {
                foreach ($rows as $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $values = $this->cleanValues($table, $row, $allowed);

                    if ($conflict !== null && array_key_exists($conflict, $values)) {
                        $existing = DB::table($table)->where($conflict, $values[$conflict])->first();
                        if ($existing) {
                            unset($values['id']);
                            DB::table($table)->where('id', $existing->id)->update($values);
                            $ids[] = $existing->id;
                            continue;
                        }
                    }

                    $values['id'] = $values['id'] ?? (string) Str::uuid();
                    DB::table($table)->insert($values);
                    $ids[] = $values['id'];
                }
            });
        } catch (\Illuminate\Database\QueryException $e) {
            return $this->dbError($e);
        }

        return $this->returning($request, $table, $ids, $admin || $def['read'] === 'public', 201);
    }

    public function update(Request $request, string $table): JsonResponse
    {
        $def = $this->definition($table);

        if (! $this->isAdmin() || ($def['writable'] ?? true) === false) {
            return $this->error('Not allowed', 401);
        }

        $query = DB::table($table);
        if ($bad = $this->applyFilters($request, $table, $query, true)) {
            return $bad;
        }

        $values = $this->cleanValues($table, (array) $request->input('values', []), null);
        unset($values['id']);
        if ($values === []) {
            return $this->error('Nothing to change', 422);
        }

        $ids = (clone $query)->pluck('id')->all();

        try {
            $query->update($values);
        } catch (\Illuminate\Database\QueryException $e) {
            return $this->dbError($e);
        }

        return $this->returning($request, $table, $ids, true);
    }

    public function destroy(Request $request, string $table): JsonResponse
    {
        $def = $this->definition($table);

        if (! $this->isAdmin() || ($def['writable'] ?? true) === false) {
            return $this->error('Not allowed', 401);
        }

        $query = DB::table($table);
        if ($bad = $this->applyFilters($request, $table, $query, true)) {
            return $bad;
        }

        try {
            $query->delete();
        } catch (\Illuminate\Database\QueryException $e) {
            return $this->dbError($e);
        }

        return response()->json(['data' => null]);
    }

    /* ---------------- helpers ---------------- */

    private function definition(string $table): array
    {
        $def = TableSchema::get($table);
        abort_if($def === null, 404, 'Unknown table');

        return $def;
    }

    private function isAdmin(): bool
    {
        $user = auth('sanctum')->user();

        return $user !== null && $user->isAdmin();
    }

    /** eq[col]=json and in[col]=json-array. Update/delete must have at least one filter. */
    private function applyFilters(Request $request, string $table, Builder $query, bool $required = false): ?JsonResponse
    {
        $source = $request->isMethod('get') ? $request->query() : $request->all();
        $eq = (array) ($source['eq'] ?? []);
        $in = (array) ($source['in'] ?? []);

        if ($required && $eq === [] && $in === []) {
            return $this->error('A filter is required', 422);
        }

        $columns = TableSchema::columns($table);

        foreach ($eq as $column => $raw) {
            if (! isset($columns[$column])) {
                return $this->error("Unknown column: $column", 400);
            }
            $value = $this->decode($raw);
            $value === null
                ? $query->whereNull($column)
                : $query->where($column, TableSchema::toDb($columns[$column], $value));
        }

        foreach ($in as $column => $raw) {
            if (! isset($columns[$column])) {
                return $this->error("Unknown column: $column", 400);
            }
            $list = $this->decode($raw);
            $list = is_array($list) ? $list : [$list];
            $query->whereIn($column, array_map(fn ($v) => TableSchema::toDb($columns[$column], $v), $list));
        }

        return null;
    }

    private function decode(mixed $raw): mixed
    {
        if (! is_string($raw)) {
            return $raw;
        }
        $decoded = json_decode($raw, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $raw;
    }

    /** "display_order:asc,created_at:desc" */
    private function parseOrder(?string $order): array
    {
        if (! $order) {
            return [];
        }
        $out = [];
        foreach (explode(',', $order) as $part) {
            [$column, $direction] = array_pad(explode(':', trim($part)), 2, 'asc');
            $out[] = [$column, strtolower($direction) === 'desc' ? 'desc' : 'asc'];
        }

        return $out;
    }

    private function parseSelect(?string $select, string $table): array|JsonResponse|null
    {
        $select = trim((string) $select);
        if ($select === '' || $select === '*') {
            return null;
        }
        $only = array_values(array_filter(array_map('trim', explode(',', $select))));
        foreach ($only as $column) {
            if (! TableSchema::hasColumn($table, $column)) {
                return $this->error("Unknown column: $column", 400);
            }
        }

        return $only;
    }

    /** Keep only known columns (and the allowed ones for visitors), converted for the database. */
    private function cleanValues(string $table, array $row, ?array $allowed): array
    {
        $values = [];
        foreach (TableSchema::columns($table) as $column => $type) {
            if (! array_key_exists($column, $row)) {
                continue;
            }
            if ($allowed !== null && ! in_array($column, $allowed, true)) {
                continue;
            }
            if ($column === 'created_at' && $row[$column] === null) {
                continue;
            }
            $values[$column] = TableSchema::toDb($type, $row[$column]);
        }

        return $values;
    }

    private function returning(Request $request, string $table, array $ids, bool $canRead, int $status = 200): JsonResponse
    {
        if (! $request->boolean('returning') || ! $canRead) {
            return response()->json(['data' => null], $status);
        }

        $rows = DB::table($table)->whereIn('id', $ids)->get()
            ->map(fn ($row) => TableSchema::formatRow($table, $row));

        return response()->json(['data' => $rows], $status);
    }

    private function error(string $message, int $status): JsonResponse
    {
        return response()->json(['error' => ['message' => $message]], $status);
    }

    private function dbError(\Illuminate\Database\QueryException $e): JsonResponse
    {
        report($e);

        $duplicate = in_array($e->errorInfo[1] ?? null, [1062, 19], true)
            || str_contains($e->getMessage(), 'UNIQUE');

        return $duplicate
            ? response()->json(['error' => ['message' => 'duplicate key value', 'code' => '23505']], 409)
            : $this->error('Could not save. Please check the data.', 422);
    }
}
