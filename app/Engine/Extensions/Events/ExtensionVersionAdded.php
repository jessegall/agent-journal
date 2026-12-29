<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Events;

/**
 * A version of an extension was fetched and checked.
 */
final readonly class ExtensionVersionAdded implements ExtensionEvent, ExtensionRecordEvent
{
    public function __construct(public string $extensionId, public string $extensionVersionId) {}
}
