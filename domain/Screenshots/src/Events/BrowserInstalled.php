<?php

declare(strict_types=1);

namespace Domain\Screenshots\Events;

/**
 * The browser a chat asked for is there.
 */
final readonly class BrowserInstalled implements BrowserInstallEvent
{
    /**
     * @param  string  $installId
     * @param  string  $inboxId
     * @param  string  $actorId  who asked for it
     */
    public function __construct(public string $installId, public string $inboxId, public string $actorId) {}
}
