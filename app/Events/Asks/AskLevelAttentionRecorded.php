<?php

declare(strict_types=1);

namespace App\Events\Asks;

use App\Asks\Contracts\AskLevelEvent;

/**
 * One step of an ask kept what came of asking its holder to look.
 */
final readonly class AskLevelAttentionRecorded implements AskEvent, AskLevelEvent
{
    public function __construct(public string $askId, public string $levelId, public string $attention) {}
}
