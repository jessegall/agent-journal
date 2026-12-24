<?php

declare(strict_types=1);

namespace App\Engine\Bus\Data;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * The identity, time and cause of one committed transition.
 */
final readonly class EventOrigin
{
    /**
     * @param  Option<ChainData>  $chain
     */
    public function __construct(
        public string $id,
        public string $actorId,
        public CarbonImmutable $happenedAt,
        public Option $chain,
    ) {}

    /**
     * Captures a fresh transition, even if the same record can complete again later.
     *
     * @param  Actor  $actor
     * @param  Option<ChainData>  $chain
     * @return self
     */
    public static function capture(Actor $actor, Option $chain): self
    {
        return new self((string) Str::ulid(), $actor->actorId(), CarbonImmutable::now(), $chain);
    }

    /**
     * The routing facts of this transition in one place.
     */
    public function routeIn(RecordReference $place, RecordReference $subject): EventRouteData
    {
        return new EventRouteData(
            key: "event:{$this->id}",
            place: $place->toText(),
            actorId: $this->actorId,
            happenedAt: $this->happenedAt,
            text: '',
            chain: $this->chain,
            subject: new Some($subject->toText()),
        );
    }
}
