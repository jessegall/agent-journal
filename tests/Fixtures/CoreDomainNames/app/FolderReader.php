<?php

declare(strict_types=1);

namespace Tests\Fixtures\CoreDomainNames\app;

final readonly class FolderReader
{
    /**
     * The shelves of a machine are no part of the domain.
     */
    public function labelOf(string $name): string
    {
        return "The shelves of {$name}";
    }

    public function folderOf(string $name): string
    {
        return "shelves/{$name}";
    }
}
