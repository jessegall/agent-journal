<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ReloadSignals;

use Domain\Chat\Attributes\CardOf;
use Domain\Chat\Contracts\RecordCard;
use Override;
use Tests\Fixtures\RefactorTools\ReloadSignals\Events\LampEvent;

/**
 * The card of a lamp.
 */
#[CardOf(Lamp::class, LampCardData::class)]
final readonly class LampCard extends RecordCard
{
    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            LampEvent::class,
        ];
    }
}
