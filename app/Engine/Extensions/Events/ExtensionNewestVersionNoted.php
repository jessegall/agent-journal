<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Events;

/**
 * A look at the repository of an extension changed what is known of its newest version.
 */
final readonly class ExtensionNewestVersionNoted implements ExtensionEvent, ExtensionRecordEvent
{
    public function __construct(public string $extensionId) {}
}
