<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Illuminate\Container\Container;
use Illuminate\Database\PostgresConnection;
use Override;

/**
 * The connection to the database, which holds every query to the limit on the records it gives back.
 */
final class LimitedConnection extends PostgresConnection
{
    /**
     * {@inheritDoc}
     *
     * @param  string  $query
     * @param  array<array-key, mixed>  $bindings
     * @param  bool  $useReadPdo
     * @param  array<array-key, mixed>  $fetchUsing
     * @return array<array-key, mixed>
     */
    #[Override]
    public function select($query, $bindings = [], $useReadPdo = true, array $fetchUsing = [])
    {
        $records = parent::select($query, $bindings, $useReadPdo, $fetchUsing);

        Container::getInstance()->make(QueryLimit::class)->check($records, $query);

        return $records;
    }
}
