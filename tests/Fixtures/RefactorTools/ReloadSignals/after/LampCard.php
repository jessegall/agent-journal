<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ReloadSignals;

use Domain\Chat\Attributes\CardOf;
use Domain\Chat\Contracts\RecordCard;
use Tests\Fixtures\RefactorTools\ReloadSignals\Events\LampEvent;
use App\Engine\Records\Attributes\ReloadSignal;

/**
 * The card of a lamp.
 */
#[CardOf(Lamp::class, LampCardData::class)]
#[ReloadSignal(LampEvent::class)]
final readonly class LampCard extends RecordCard
{
}
