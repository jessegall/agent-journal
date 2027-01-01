<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Events;

/**
 * An owner approved uninstalling an extension or deleting its kept data.
 */
final readonly class ExtensionRemovalRequested implements ExtensionEvent, ExtensionInstallEvent, ExtensionRecordEvent
{
    public function __construct(public string $extensionId) {}
}
