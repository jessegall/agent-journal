<?php

declare(strict_types=1);

namespace Tests\Commands\Setups;

use App\Projects\Dtos\ProjectExport;
use App\Projects\Project\ProjectExportCatalogue;
use App\Setups\Commands\ChooseSetupFolder\ChooseSetupFolderCommand;
use App\Setups\Exceptions\SetupRefused;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * On a journal of the owner's machine, the folder chosen on the setup's folder step is asked for and the run moves on
 * to the connected projects; a page showing an older revision is refused.
 */
#[TestsCommand(ChooseSetupFolderCommand::class)]
final class ChooseSetupFolderTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_folder_is_requested_and_the_run_moves_on(): void
    {
        $run = $this->journal->welcomeRunAt('machine-folder');

        $this->journal->asOwner(new ChooseSetupFolderCommand($run->id, 2, '/home/lee/shop'));

        $hostPaths = array_map(
            fn (ProjectExport $export) => $export->hostPath,
            $this->app->make(ProjectExportCatalogue::class)->waiting(),
        );
        $this->assertSame(['projects-connected', 3], [$run->refresh()->step_key, $run->revision]);
        $this->assertContains('/home/lee/shop', $hostPaths);
    }

    public function test_a_page_showing_an_older_revision_is_refused(): void
    {
        $run = $this->journal->welcomeRunAt('machine-folder');

        $this->expectExceptionObject(SetupRefused::changedMeanwhile());

        $this->journal->asOwner(new ChooseSetupFolderCommand($run->id, 1, '/home/lee/shop'));
    }
}
