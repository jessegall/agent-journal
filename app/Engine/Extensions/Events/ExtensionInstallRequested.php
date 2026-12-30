<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Events;

/**
 * An owner approved the install of a version.
 */
final readonly class ExtensionInstallRequested implements ExtensionEvent, ExtensionRecordEvent, ExtensionInstallEvent
{
    public function __construct(public string $extensionId, public string $extensionVersionId) {}
}
