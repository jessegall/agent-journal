<?php

declare(strict_types=1);

namespace App\Engine\Sharing;

use App\Authorization\Authorize;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\SignedInUserReader;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Exceptions\SharedPageRefused;
use App\Engine\Records\RecordReference;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Reads a record for somebody who is about to share it.
 */
final readonly class SharedRecordReader
{
    public function __construct(
        private RecordTypeRegistry $records,
        private SignedInUserReader $signedIn,
        private Gate $gate,
    ) {}

    /**
     * The record of the reference; refused for anyone but the person signed in to this request who may read and change
     * it.
     *
     * @param  Actor  $actor
     * @param  RecordReference  $reference
     * @return RootModel
     *
     * @throws SharedPageRefused
     */
    public function read(Actor $actor, RecordReference $reference): RootModel
    {
        $isPerson = $this->signedIn->actingId()
            ->filter(static fn (string $id): bool => $id === $actor->actorId())
            ->isDefined();

        $gate = $this->gate->forUser($actor);

        foreach ($this->records->findShownRecord($reference) as $record) {
            if ($isPerson && $gate->allows(Authorize::Read->value, $record)
                && $gate->allows(Authorize::Update->value, $record)) {
                return $record;
            }
        }

        throw SharedPageRefused::notAllowed();
    }
}
