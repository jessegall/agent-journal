<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\ActorOriginSource;
use App\Engine\Domains\Contracts\Journal;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Reads which actors come from another journal, from every source the enabled domains offer.
 */
#[Scoped]
final readonly class ActorOriginReader implements Contracts\ActorOriginReader
{
    public function __construct(private Journal $journal) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function originsOf(array $actorIds): array
    {
        if ($actorIds === []) {
            return [];
        }

        $origins = [];

        foreach ($this->journal->extensions()->implementing(ActorOriginSource::class)->make() as $source) {
            $origins += $source->originsOf($actorIds);
        }

        return $origins;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorIdsFromElsewhere(): array
    {
        $actorIds = [];

        foreach ($this->journal->extensions()->implementing(ActorOriginSource::class)->make() as $source) {
            array_push($actorIds, ...$source->actorIdsFromElsewhere());
        }

        return $actorIds;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isAnyFromElsewhere(): bool
    {
        return array_any(
            $this->journal->extensions()->implementing(ActorOriginSource::class)->make(),
            static fn (ActorOriginSource $source): bool => $source->isAnyFromElsewhere(),
        );
    }
}
