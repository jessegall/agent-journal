<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerStaticMethods;

/**
 * The note the fixture's handler archives.
 */
final class Note
{
    public bool $isArchived = false;

    public function __construct(public string $title, public bool $isChecked = false) {}

    public function archive(): void
    {
        $this->isArchived = true;
    }

    public function isArchived(): bool
    {
        return $this->isArchived;
    }

    public function isChecked(): bool
    {
        return $this->isChecked;
    }
}
