<?php

declare(strict_types=1);

namespace App\Processes\Readers;

use App\Actors\ActorReference;
use App\Actors\Enums\ActorAbility;
use App\Agents\Models\AgentStackRecord;
use App\Processes\Readers\Contracts\Work\WorkProgress as WorkProgressContract;
use App\States\Dtos\WorkReference;
use Carbon\CarbonImmutable;

final readonly class WorkProgress implements WorkProgressContract
{
    public function enteredAt(ActorReference $actor, WorkReference $work): CarbonImmutable|null
    {
        if (! ActorAbility::WorksInSessions->isHeldBy($actor)) {
            return null;
        }

        $earliestEntry = null;

        AgentStackRecord::query()->historyOf($actor)->chunkById(
            50,
            function ($stacks) use ($work, &$earliestEntry): void {
                foreach ($stacks as $stack) {
                    $entry = $stack->frames->entryFor($work);

                    if ($entry !== null && ($earliestEntry === null || $entry->lessThan($earliestEntry))) {
                        $earliestEntry = $entry;
                    }
                }
            },
        );

        return $earliestEntry;
    }
}
