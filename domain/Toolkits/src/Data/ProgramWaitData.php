<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;

/**
 * What an image made for a program takes on as it starts to wait for its build.
 */
final class ProgramWaitData extends JournalData
{
    /**
     * @param  list<string>  $toolkits
     * @param  string  $driver  the key of the driver the agent runs on
     * @param  string  $allowedByActorId  the user who allowed it
     */
    public function __construct(
        public readonly array $toolkits,
        public readonly string $driver,
        public readonly string $allowedByActorId,
    ) {}
}
