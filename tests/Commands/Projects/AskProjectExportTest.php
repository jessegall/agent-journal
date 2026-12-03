<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Projects\Commands\AskProjectExport\AskProjectExportCommand;
use App\Projects\Dtos\ProjectExport;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Project\ProjectExportCatalogue;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner asks for a folder of the machine under a name: it waits for the updater to bind it, and a name already
 * asked for is refused, leaving the list as it was.
 */
#[TestsCommand(AskProjectExportCommand::class)]
final class AskProjectExportTest extends TestCase
{
    use RefreshHookDatabase;

    private const string BOOKS = '/home/lee/my books';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->askFolders([]);
    }

    public function test_an_asked_folder_waits_for_the_updater(): void
    {
        $this->journal->asOwner(new AskProjectExportCommand('books', self::BOOKS));

        $this->assertSame(['books'], $this->waitingIds());
    }

    public function test_a_name_asked_for_already_is_refused(): void
    {
        $this->journal->asOwner(new AskProjectExportCommand('books', self::BOOKS));

        $this->expectExceptionObject(ProjectFolderRefused::exportAsked('books'));

        $this->journal->asOwner(new AskProjectExportCommand('books', '/srv/other'));
    }

    /**
     * @return list<string>
     */
    private function waitingIds(): array
    {
        return array_map(
            fn (ProjectExport $export) => $export->id,
            $this->app->make(ProjectExportCatalogue::class)->waiting(),
        );
    }
}
