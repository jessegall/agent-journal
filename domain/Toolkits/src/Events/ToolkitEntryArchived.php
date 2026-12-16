<?php

declare(strict_types=1);

namespace Domain\Toolkits\Events;

/**
 * A catalogue entry was archived, at its version.
 */
final readonly class ToolkitEntryArchived implements ToolkitEntryEvent
{
    public function __construct(public string $entryId, public int $version) {}
}
