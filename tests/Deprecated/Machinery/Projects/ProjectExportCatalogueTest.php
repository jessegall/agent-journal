<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Projects;

use App\Deprecated\Projects\Dtos\ProjectExport;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;
use App\Deprecated\Projects\Project\ProjectExportCatalogue;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

/**
 * The journal reads the installation's export list as the updater wrote its binds: each id with its machine folder,
 * a path with spaces whole, and where the daemon sees it; no list exports nothing. A folder the owner asks for waits
 * until the updater bound it, and a name asked twice is refused.
 */
#[TestsMachinery(ProjectExportCatalogue::class)]
final class ProjectExportCatalogueTest extends TestCase
{
    private const string BOOKS = '/home/lee/my books';

    public function test_each_listed_export_is_read_with_its_daemon_folder(): void
    {
        $this->journal->exportFolders(['orchard' => '/srv/orchard', 'books' => self::BOOKS]);
        $catalogue = $this->app->make(ProjectExportCatalogue::class);

        $this->assertEquals(
            [
                new ProjectExport('orchard', '/srv/orchard', '/srv/journal/project-exports/orchard'),
                new ProjectExport('books', self::BOOKS, '/srv/journal/project-exports/books'),
            ],
            $catalogue->all(),
        );
        $this->assertSame(self::BOOKS, $catalogue->find('books')->get()->hostPath);
        $this->assertTrue($catalogue->find('gone')->isEmpty());
    }

    public function test_no_list_exports_nothing(): void
    {
        config()->set('project-exports.list', 'storage/framework/testing/no-project-exports.list');

        $this->assertSame([], $this->app->make(ProjectExportCatalogue::class)->all());
    }

    public function test_an_requested_folder_waits_until_the_updater_bound_it(): void
    {
        $this->journal->exportFolders(['orchard' => '/srv/orchard'])->requestFolders(['orchard' => '/srv/orchard']);
        $catalogue = $this->app->make(ProjectExportCatalogue::class);

        $catalogue->request('books', self::BOOKS);

        $this->assertEquals([new ProjectExport('books', self::BOOKS, '/srv/journal/project-exports/books')], $catalogue->waiting());
    }

    public function test_a_name_requested_twice_is_refused(): void
    {
        $this->journal->requestFolders(['books' => self::BOOKS]);

        $this->expectExceptionObject(ProjectFolderRefused::exportRequested('books'));

        $this->app->make(ProjectExportCatalogue::class)->request('books', '/srv/other');
    }
}
