<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\SourceOf;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\EventSource;
use App\Engine\Bus\Data\EventRouteData;
use App\Engine\Records\RecordReference;
use Carbon\CarbonImmutable;
use Override;
use Tests\Fixtures\DockCards\Bookmark;

/**
 * The facts of a call at a desk, for the one whose desk it is.
 */
#[SourceOf(DeskCalled::class)]
final readonly class DeskCalledSource implements EventSource
{
    /**
     * {@inheritDoc}
     *
     * @param  DeskCalled  $event
     */
    #[Override]
    public function routesOf(BusMessage $event): array
    {
        return [
            new EventRouteData(
                key: "call:{$event->callId}",
                place: RecordReference::to(Bookmark::class, $event->actorId)->toText(),
                actorId: $event->actorId,
                happenedAt: CarbonImmutable::now(),
                text: $event->text,
                chain: $event->chain,
            ),
        ];
    }

    /**
     * {@inheritDoc}
     *
     * @param  DeskCalled  $event
     */
    #[Override]
    public function routesFor(BusMessage $event, Actor $actor): array
    {
        return $actor->actorId() === $event->actorId ? $this->routesOf($event) : [];
    }
}
