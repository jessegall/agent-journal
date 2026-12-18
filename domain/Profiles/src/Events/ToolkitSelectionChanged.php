<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

/**
 * A profile's selection got a draft, lost it, applied a choice or was retired, at its version.
 */
final readonly class ToolkitSelectionChanged implements ToolkitSelectionEvent
{
    public function __construct(public string $selectionId, public int $version) {}
}
