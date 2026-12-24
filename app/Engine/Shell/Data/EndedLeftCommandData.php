<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Data\JournalData;

/**
 * A command that was left in a container and ended there, with the agent whose container it was.
 */
final class EndedLeftCommandData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $container
     * @param  string  $agent  the name of the agent
     * @param  int  $endedAt  in seconds since 1970
     */
    public function __construct(
        public readonly string $name,
        public readonly string $container,
        public readonly string $agent,
        public readonly int $endedAt,
    ) {}
}
