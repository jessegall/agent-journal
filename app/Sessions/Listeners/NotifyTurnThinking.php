<?php

declare(strict_types=1);

namespace App\Sessions\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Http\Enums\PageData;
use App\Http\Events\PageDataChanged;
use App\Sessions\Events\TurnThinkingChanged;
use Generator;

/**
 * Notifies the inbox a turn replies in that the turn's thinking changed, so a page open on it reads it again.
 *
 * @deprecated
 */
final readonly class NotifyTurnThinking implements Listener
{
    /**
     * @return Generator<int, PageDataChanged, mixed, void>
     */
    public function handle(TurnThinkingChanged $event): Generator
    {
        if ($event->replyInboxId !== null) {
            yield new PageDataChanged(PageData::TurnThinking, $event->replyInboxId);
        }
    }
}
