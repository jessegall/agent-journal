<?php

declare(strict_types=1);

namespace App\Engine\Domains\QueryPlans;

use Illuminate\Database\Connection;

/**
 * A query that waits to be explained, with the values it was sent with and the file that sent it.
 */
final readonly class PendingLook
{
    /**
     * @param  Connection  $connection
     * @param  string  $sql
     * @param  array<array-key, mixed>  $bindings
     * @param  string  $file
     */
    public function __construct(
        public Connection $connection,
        public string $sql,
        public array $bindings,
        public string $file,
    ) {}
}
