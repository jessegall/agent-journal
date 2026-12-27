<?php

declare(strict_types=1);

namespace Tests\Support;

use Override;
use Tests\Fixtures\DockCards\BookmarkResource;
use Tests\Fixtures\DockCards\BookmarksDomain;
use Tests\Fixtures\DockCards\CreateBookmarkCommand;
use Tests\Fixtures\DockCards\CreateBookmarkData;

/**
 * Supplies bookmarks to tests of features that work with records from any domain.
 */
trait SeedsBookmarks
{
    /**
     * Adds the bookmark schema when an earlier test migrated the shared database without the fixture.
     */
    protected function setUpSeedsBookmarks(): void
    {
        $this->artisan('migrate', [
            '--path' => base_path('tests/Fixtures/DockCards/migrations'),
            '--realpath' => true,
        ]);
    }

    #[Override]
    protected function extraDomains(): array
    {
        return [...parent::extraDomains(), BookmarksDomain::class];
    }

    /**
     * Creates a titled bookmark through its command.
     */
    protected function bookmark(string $title = 'Stock list'): BookmarkResource
    {
        $data = CreateBookmarkData::from(['title' => $title]);

        return $this->dispatch(new CreateBookmarkCommand($data));
    }
}
