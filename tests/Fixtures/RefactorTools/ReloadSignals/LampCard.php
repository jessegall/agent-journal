<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ReloadSignals;

use Domain\Chat\Contracts\RecordCard;
use Override;
use Tests\Fixtures\RefactorTools\ReloadSignals\Events\LampEvent;

/**
 * The card of a lamp.
 */
final readonly class LampCard extends RecordCard
{
    #[Override]
    public static function recordClass(): string
    {
        return Lamp::class;
    }

    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            LampEvent::class,
        ];
    }

    #[Override]
    protected function cardDataClass(): string
    {
        return LampCardData::class;
    }
}
