<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Records\Contracts\WaitingRecordReader;
use App\Engine\Records\WaitingRecordFilters;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\SignalledResolver;
use Override;

/**
 * How many records of every domain wait for the viewer, read again after the events of each.
 *
 * @implements PageResolver<int>
 */
final readonly class WaitingCountResolver implements PageResolver, SignalledResolver
{
    public function __construct(private WaitingRecordReader $waiting, private CurrentActor $current) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): int
    {
        return count($this->waiting->findMany(WaitingRecordFilters::for($this->current->actor())));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        return $this->waiting->reloadSignals();
    }
}
