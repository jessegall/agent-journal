<?php

declare(strict_types=1);

namespace App\Engine\Domains\Events;

/**
 * A query was answered without the database, as it was asked before.
 */
final readonly class QueryRemembered
{
    public function __construct(public string $sql) {}
}
