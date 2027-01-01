<?php

declare(strict_types=1);

namespace Tests\Hooks;

use Closure;
use Override;
use PDOStatement;

/**
 * A statement of the database that says how many rows it gave back or changed.
 */
final class CountingStatement extends PDOStatement
{
    /**
     * @param  Closure(string, int): void  $count  gets the statement and its rows
     */
    protected function __construct(private readonly Closure $count) {}

    /**
     * {@inheritDoc}
     *
     * @param  array<array-key, mixed>|null  $params
     */
    #[Override]
    public function execute(array|null $params = null): bool
    {
        $done = parent::execute($params);

        ($this->count)($this->queryString, $this->rowCount());

        return $done;
    }
}
