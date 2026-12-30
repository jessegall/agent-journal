<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Events;

/**
 * An install that a user approved is done, or failed.
 */
final readonly class ExtensionInstallEnded implements ExtensionEvent, ExtensionRecordEvent, ExtensionInstallEvent
{
    public function __construct(
        public string $extensionId,
        public string $extensionVersionId,
        public string $name,
        public bool $isInstalled,
        public string $approvedByActorId,
    ) {}
}
