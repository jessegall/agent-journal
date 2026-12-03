<?php

declare(strict_types=1);

namespace App\Processes\Events;

/**
 * A check's run gave no result: its assessment found problems. Raised once per assessment after it is stored, for the
 * run's actor and the project owner, with every problem code.
 */
final readonly class EvidenceFoundInvalid implements ProcessEvent
{
    /**
     * @param  list<string>  $codes
     */
    public function __construct(
        public string $resultId,
        public string $partRunId,
        public string $actorType,
        public string $actorId,
        public array $codes,
    ) {}
}
