<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Events;

/**
 * The data of an extension that is not installed was kept or deleted.
 */
final readonly class ExtensionDataChanged implements ExtensionEvent
{
    public function __construct(public string $extensionId) {}
}
