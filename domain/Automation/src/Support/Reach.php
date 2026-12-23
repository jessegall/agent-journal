<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Automation\Data\ActionData;
use Domain\Automation\Data\TriggerData;
use Domain\Core\Inboxes\Models\Inbox;

/** The records a definition reads and writes beyond its home. */
final readonly class Reach
{
    /**
     * @param  RecordReference  $home
     * @param  Option<RecordReference>  $source
     * @param  Option<RecordReference>  $destination
     */
    private function __construct(
        public RecordReference $home,
        public Option $source,
        public Option $destination,
    ) {}

    /** The additional records named by the definition. */
    public static function of(TriggerData $trigger, ActionData $action, RecordReference $home): self
    {
        $source = $trigger->sourceInbox();
        $destination = Option::fromArraysValue($action->input, 'to');

        return new self($home, self::outside($source, $home), self::outside($destination, $home));
    }

    /** Whether the definition names any additional record. */
    public function leavesHome(): bool
    {
        return $this->source->isDefined() || $this->destination->isDefined();
    }

    /** The place where the trigger listens. */
    public function listeningPlace(): RecordReference
    {
        return $this->source->getOrElse($this->home);
    }

    /** Whether the actor can see the sources and destinations. */
    public function isReadableBy(Actor $actor, PlaceAccessRegistry $places): bool
    {
        return $this->source->filterNot($places->mayRead($actor, ?))->isEmpty()
            && $this->destination->filterNot($places->mayRead($actor, ?))->isEmpty();
    }

    /** Whether the actor can read the source and write in the destination. */
    public function isAllowedFor(Actor $actor, PlaceAccessRegistry $places): bool
    {
        return $places->mayWrite($actor, $this->home)
            && $this->source->filterNot($places->mayListen($actor, ?))->isEmpty()
            && $this->destination->filterNot($places->mayWrite($actor, ?))->isEmpty();
    }

    /**
     * The additional inbox, when the definition names one.
     *
     * @param  Option<string>  $id
     * @param  RecordReference  $home
     * @return Option<RecordReference>
     */
    private static function outside(Option $id, RecordReference $home): Option
    {
        return $id->map(RecordReference::to(Inbox::class, ?))->filterNot($home->equals(...));
    }
}
