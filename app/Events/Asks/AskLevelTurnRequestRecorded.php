<?php

declare(strict_types=1);

namespace App\Events\Asks;

use App\Asks\Contracts\AskLevelEvent;

/**
 * One step of an ask kept how its holder was asked for a turn.
 */
final readonly class AskLevelTurnRequestRecorded implements AskEvent, AskLevelEvent
{
    public function __construct(public string $askId, public string $levelId, public string $turnRequest) {}
}
