<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use Domain\Automation\Contracts\PlaceAccess;
use Domain\Automation\Exceptions\RegistrationConflict;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Who may see and change the automations of a record, as the domain of that record decides. Nobody may in a record of
 * a domain that supplies no PlaceAccess.
 */
final readonly class PlaceAccessRegistry
{
    public function __construct(
        private Journal $journal,
        private RecordTypeRegistry $types,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Whether the actor may read in the place.
     */
    public function mayRead(Actor $actor, RecordReference $place): bool
    {
        return $this->accessOf($place)
            ->filter(static fn (PlaceAccess $access): bool => $access->mayRead($actor, $place->id))
            ->isDefined();
    }

    /**
     * Whether the actor may read in every one of the places.
     *
     * @param  Actor  $actor
     * @param  list<RecordReference>  $places
     * @return bool
     */
    public function mayReadAll(Actor $actor, array $places): bool
    {
        return array_all($places, $this->mayRead($actor, ?));
    }

    /**
     * Whether the actor may write in the place.
     */
    public function mayWrite(Actor $actor, RecordReference $place): bool
    {
        return $this->accessOf($place)
            ->filter(static fn (PlaceAccess $access): bool => $access->mayWrite($actor, $place->id))
            ->isDefined();
    }

    /**
     * Whether the actor currently takes part in the inbox the definition listens to.
     */
    public function mayListen(Actor $actor, RecordReference $place): bool
    {
        return $place->isOf(Inbox::class)
            && $this->inboxes->exists(InboxFilters::forActor($actor)->only($place->id));
    }

    /**
     * What decides about the records of the type of the place.
     *
     * @param  RecordReference  $place
     * @return Option<PlaceAccess>
     */
    private function accessOf(RecordReference $place): Option
    {
        $byRecord = $this->journal->extensions()
            ->implementing(PlaceAccess::class)
            ->keyedBy(ForRecord::class, 'model', RegistrationConflict::twoClasses(...));

        return $this->types->findClassOf($place->type)
            ->flatMap(Option::fromArraysValue($byRecord, ?))
            ->map(static fn (JournalClass $class): PlaceAccess => $class->make());
    }
}
