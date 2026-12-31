<?php

declare(strict_types=1);

namespace Domain\TestExtension\Triggers;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\ActorSource;
use App\Engine\Triggers\Contracts\ActorTrigger;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\Dto\TriggerFacts;
use App\Enums\Icon;
use Domain\TestExtension\Events\NoteCreated;
use Generator;
use Override;

/**
 * The actor created a note.
 */
#[TriggeredOn(
    NoteCreatedConditionData::KEY,
    NoteCreated::class,
    'test_extension.note_created',
    Icon::Book,
    NoteCreatedConditionData::class,
)]
final readonly class NoteCreatedTrigger implements ActorSource, ActorTrigger
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function factsFor(BusMessage $event): Generator
    {
        if ($event instanceof NoteCreated) {
            yield new NoteCreatedFact($event->actorId);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function matches(TriggerFacts $facts, TriggerConditionData $condition): bool
    {
        return $facts instanceof NoteCreatedFact && $condition instanceof NoteCreatedConditionData;
    }
}
