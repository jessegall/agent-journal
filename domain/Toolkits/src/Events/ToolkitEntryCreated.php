<?php

declare(strict_types=1);

namespace Domain\Toolkits\Events;

/**
 * A catalogue entry was created, at its version.
 */
final readonly class ToolkitEntryCreated implements ToolkitEntryEvent
{
    public function __construct(public string $entryId, public int $version) {}
}
