<?php

declare(strict_types=1);

namespace Tests\Machinery\Projects;

use App\Projects\Dtos\ProjectExport;
use App\Projects\Project\ProjectExportCatalogue;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

/**
 * The journal reads the installation's export list as the updater wrote its binds: each id with its machine folder,
 * a path with spaces whole, and where the daemon sees it; no list exports nothing.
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
}
