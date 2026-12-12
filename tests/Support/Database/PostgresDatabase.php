<?php

declare(strict_types=1);

namespace Tests\Support\Database;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('pg_database')]
final class PostgresDatabase extends Model
{
    // ----------[ Queries ]----------

    public static function existsOn(string $connection, string $name): bool
    {
        return self::on($connection)->where('datname', $name)->exists();
    }
}
