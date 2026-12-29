<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Data\TriggerData;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * The records a definition reads and writes beyond its home.
 */
final readonly class Reach
{
    /**
     * @param  RecordReference  $home
     * @param  Option<RecordReference>  $source
     * @param  Option<RecordReference>  $destination
     * @param  Option<CheckTriggerData>  $check
     */
    private function __construct(
        public RecordReference $home,
        public Option $source = new None(),
        public Option $destination = new None(),
        public Option $check = new None(),
    ) {}

    /**
     * The records beyond the home: where the trigger listens and the chat its action reaches.
     *
     * @param  TriggerData  $trigger
     * @param  RecordReference  $home
     * @param  Option<string>  $chatId
     * @return self
     */
    public static function of(TriggerData $trigger, RecordReference $home, Option $chatId = new None()): self
    {
        $source = $trigger->sourceInbox();

        $source = self::outside($home, $source);
        $destination = self::outside($home, $chatId);

        return new self($home, $source, $destination, $trigger->check());
    }

    /**
     * Whether the definition names any additional record.
     */
    public function leavesHome(): bool
    {
        return $this->source->isDefined() || $this->destination->isDefined();
    }

    /**
     * The place where the trigger listens.
     */
    public function listeningPlace(): RecordReference
    {
        return $this->source->getOrElse($this->home);
    }

    /**
     * The places beyond the home, where the trigger listens and where the action writes.
     *
     * @return list<RecordReference>
     */
    public function otherPlaces(): array
    {
        return [...$this->source, ...$this->destination];
    }

    /**
     * Whether the actor can read the source and write in the destination.
     */
    public function isAllowedFor(Actor $actor, PlaceAccessRegistry $places): bool
    {
        return $places->mayWrite($actor, $this->home)
            && $this->mayUseOtherPlaces($actor, $places);
    }

    /**
     * Whether the actor can use the source and destination anywhere beyond the home.
     */
    public function mayUseOtherPlaces(Actor $actor, PlaceAccessRegistry $places): bool
    {
        return $this->source->filterNot($places->mayListen($actor, ?))->isEmpty()
            && $this->destination->filterNot($places->mayWrite($actor, ?))->isEmpty();
    }

    /**
     * The additional inbox, when the definition names one.
     *
     * @param  RecordReference  $home
     * @param  Option<string>  $id
     * @return Option<RecordReference>
     */
    private static function outside(RecordReference $home, Option $id = new None()): Option
    {
        return $id->map(RecordReference::to(Inbox::class, ?))->filterNot($home->equals(...));
    }
}
