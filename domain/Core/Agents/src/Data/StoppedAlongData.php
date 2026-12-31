<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Data\JournalData;

/**
 * With which agent an agent stopped, and which of its processes ran then.
 */
final class StoppedAlongData extends JournalData
{
    /**
     * @param  string  $stopperActorId
     * @param  array<string, string>  $processes  names by process id
     */
    public function __construct(
        public readonly string $stopperActorId,
        #[KeyedByName('the id of each process')]
        public readonly array $processes,
    ) {}
}
