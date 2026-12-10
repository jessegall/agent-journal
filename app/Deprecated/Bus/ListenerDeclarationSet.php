<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\ListenerOwnership;
/**
 * The declared listeners by event and the ownership rules for their registration.
 *
 * @deprecated
 */
final readonly class ListenerDeclarationSet
{
    /**
     * @param  array<string, list<string>>  $events
     * @param  array<string, list<string>>  $inCommandTransaction  the listeners the command's transaction runs, by event
     * @param  array<string, list<string>>  $durable  the listeners each fact is written for and delivered to, by event
     */
    public function __construct(
        public array $events,
        public ListenerOwnership $ownership,
        public array $inCommandTransaction = [],
        public array $durable = [],
    ) {}
}
