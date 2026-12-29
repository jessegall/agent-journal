<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Events;

/**
 * The data of an extension was kept or deleted, or what its installed version declares was noted.
 */
final readonly class ExtensionDataChanged implements ExtensionEvent, ExtensionRecordEvent
{
    public function __construct(public string $extensionId) {}
}
