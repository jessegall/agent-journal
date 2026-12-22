<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageFamilies;

use Inertia\ProvidesScrollMetadata;
use Override;

/**
 * The pages of a list at its first one.
 */
final readonly class PagesOfOne implements ProvidesScrollMetadata
{
    #[Override]
    public function getPageName(): string
    {
        return 'page';
    }

    #[Override]
    public function getPreviousPage(): int|string|null
    {
        return null;
    }

    #[Override]
    public function getNextPage(): int|string|null
    {
        return 2;
    }

    #[Override]
    public function getCurrentPage(): int|string|null
    {
        return 1;
    }
}
