<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ReloadSignals;

use App\Http\RecordCards\ModelRecordCard;
use Override;
use Tests\Fixtures\RefactorTools\ReloadSignals\Events\LampEvent;
use App\Engine\Records\Attributes\ReloadSignal;

/**
 * The card of a lamp.
 */
#[ReloadSignal(LampEvent::class)]
final readonly class LampCard extends ModelRecordCard
{
    #[Override]
    public static function recordClass(): string
    {
        return Lamp::class;
    }

    #[Override]
    protected function cardDataClass(): string
    {
        return LampCardData::class;
    }
}
