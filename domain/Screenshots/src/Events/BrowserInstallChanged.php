<?php

declare(strict_types=1);

namespace Domain\Screenshots\Events;

/**
 * The browser was asked for in a chat, or its installation went on.
 */
final readonly class BrowserInstallChanged implements BrowserInstallEvent
{
    public function __construct(public string $installId, public string $inboxId) {}
}
