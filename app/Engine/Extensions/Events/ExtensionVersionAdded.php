<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A version of an extension was fetched and checked.
 */
final readonly class ExtensionVersionAdded implements BusMessage
{
    public function __construct(public string $extensionId, public string $extensionVersionId) {}
}
