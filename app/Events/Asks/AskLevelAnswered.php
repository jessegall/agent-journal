<?php

declare(strict_types=1);

namespace App\Events\Asks;

use App\Asks\Contracts\AskLevelEvent;

/**
 * The holder of one step of an ask answered it.
 */
final readonly class AskLevelAnswered implements AskEvent, AskLevelEvent
{
    public function __construct(public string $askId, public string $levelId) {}
}
