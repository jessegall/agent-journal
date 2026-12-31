<?php

declare(strict_types=1);

namespace Domain\TestExtension\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;

/**
 * A record that goes on to the next agent when that one gets the work.
 */
final readonly class PassedOnRecord
{
    public function __construct(private AgentsApi $agents, private CurrentActor $current) {}

    /**
     * Gives the record to the next agent, in the name of the lead above both.
     */
    public function passOn(RecordReference $record, string $leadActorId, string $nextActorId): void
    {
        $this->current->actingAs($leadActorId, function () use ($record, $nextActorId): void {
            $this->agents->handOverRecord($record, $nextActorId);
        });
    }
}
