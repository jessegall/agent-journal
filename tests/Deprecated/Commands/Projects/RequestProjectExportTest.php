<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Projects;

use App\Deprecated\Projects\Commands\RequestProjectExport\RequestProjectExportCommand;
use App\Deprecated\Projects\Dtos\ProjectExport;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;
use App\Deprecated\Projects\Project\ProjectExportCatalogue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner asks for a folder of the machine under a name: it waits for the updater to bind it, and a name already
 * asked for is refused, leaving the list as it was.
 */
#[TestsCommand(RequestProjectExportCommand::class)]
final class RequestProjectExportTest extends TestCase
{
    use RefreshHookDatabase;

    private const string BOOKS = '/home/lee/my books';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->requestFolders([]);
    }

    public function test_an_requested_folder_waits_for_the_updater(): void
    {
        $this->journal->asOwner(new RequestProjectExportCommand('books', self::BOOKS));

        $this->assertSame(['books'], $this->waitingIds());
    }

    public function test_a_name_requested_for_already_is_refused(): void
    {
        $this->journal->asOwner(new RequestProjectExportCommand('books', self::BOOKS));

        $this->expectExceptionObject(ProjectFolderRefused::exportRequested('books'));

        $this->journal->asOwner(new RequestProjectExportCommand('books', '/srv/other'));
    }

    /**
     * @return list<string>
     */
    private function waitingIds(): array
    {
        $waiting = $this->app->make(ProjectExportCatalogue::class)->waiting();

        return array_map(
            fn (ProjectExport $export) => $export->id,
            $waiting,
        );
    }
}
