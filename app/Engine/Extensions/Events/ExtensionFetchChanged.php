<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Events;

/**
 * A look at a link started, or ended with a version or without one.
 */
final readonly class ExtensionFetchChanged implements ExtensionLookupEvent
{
    public function __construct(public string $actorId) {}
}
