<?php

declare(strict_types=1);

namespace Domain\Toolkits\Events;

/**
 * A catalogue entry got a new revision, at its version.
 */
final readonly class ToolkitEntryUpdated implements ToolkitEntryEvent
{
    public function __construct(public string $entryId, public int $version) {}
}
