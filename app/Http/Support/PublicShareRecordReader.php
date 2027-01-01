<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Authorization\Authorize;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\SignedInUserReader;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Contracts\Shareable;
use App\Engine\Records\RecordReference;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Finds the record somebody may share by a public link: a person in their own request, who may read and change it.
 */
final readonly class PublicShareRecordReader
{
    public function __construct(
        private RecordTypeRegistry $records,
        private CurrentActor $current,
        private SignedInUserReader $signedIn,
        private Gate $gate,
    ) {}

    /**
     * The record of the reference; none for another type, a hidden record, anyone but a signed-in person and one who
     * may not change it.
     *
     * @param  RecordReference  $reference
     * @return Option<RootModel&Shareable>
     */
    public function find(RecordReference $reference): Option
    {
        $actor = $this->current->actor();

        if (! $this->isPerson($actor) || ! in_array($reference->type, $this->records->shareableTypes(), true)) {
            return new None();
        }

        foreach ($this->records->findShownRecord($reference) as $record) {
            if ($record instanceof Shareable && $this->mayChange($actor, $record)) {
                return new Some($record);
            }
        }

        return new None();
    }

    /**
     * Whether the actor is the person signed in to this request.
     */
    private function isPerson(Actor $actor): bool
    {
        return $this->signedIn->actingId()->filter(static fn (string $id): bool => $id === $actor->actorId())->isDefined();
    }

    /**
     * Whether the policy lets the actor read and change the record.
     */
    private function mayChange(Actor $actor, RootModel $record): bool
    {
        $gate = $this->gate->forUser($actor);

        return $gate->allows(Authorize::Read->value, $record) && $gate->allows(Authorize::Update->value, $record);
    }
}
