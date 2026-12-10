<?php

declare(strict_types=1);

namespace App\Processes\Readers;

use App\Actors\ActorReference;
use App\Agents\Models\AgentStackRecord;
use App\Processes\Readers\Contracts\Work\WorkProgress as WorkProgressContract;
use App\States\Dtos\WorkReference;
use Carbon\CarbonImmutable;

/**
 * @deprecated
 */
final readonly class WorkProgress implements WorkProgressContract
{
    public function enteredAt(ActorReference $actor, WorkReference $work): CarbonImmutable|null
    {
        $earliestEntry = null;

        AgentStackRecord::query()->historyOf($actor)->chunkById(
            50,
            function ($stacks) use ($work, &$earliestEntry): void {
                foreach ($stacks as $stack) {
                    $entry = $stack->frames->entryFor($work);

                    if ($this->isBeforeFirstEntry($entry, $earliestEntry)) {
                        $earliestEntry = $entry;
                    }
                }
            },
        );

        return $earliestEntry;
    }

    /** @phpstan-assert-if-true !=null $entry */
    private function isBeforeFirstEntry(
        CarbonImmutable|null $entry = null,
        CarbonImmutable|null $earliestEntry = null,
    ): bool {
        return $entry !== null && ($earliestEntry === null || $entry->lessThan($earliestEntry));
    }
}
