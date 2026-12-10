<?php

declare(strict_types=1);

namespace App\Inboxes\Events;

/**
 * An inbox was opened.
 *
 * @deprecated
 */
final readonly class InboxOpened implements InboxEvent
{
    public function __construct(public string $inboxId) {}
}
