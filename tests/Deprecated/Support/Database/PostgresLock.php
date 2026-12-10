<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Database;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('pg_locks')]
final class PostgresLock extends Model
{
    public static function holdsAdvisoryLock(int $space, string $name): bool
    {
        return self::query()
            ->where('locktype', 'advisory')
            ->where('classid', $space)
            ->whereRaw('objid = hashtext(?)::oid', [$name])
            ->whereRaw('pid = pg_backend_pid()')
            ->exists();
    }
}
