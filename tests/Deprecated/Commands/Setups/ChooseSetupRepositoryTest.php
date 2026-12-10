<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Setups;

use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;
use App\Deprecated\Setups\Commands\ChooseSetupRepository\ChooseSetupRepositoryCommand;
use App\Deprecated\Setups\Exceptions\SetupRefused;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsCommand(ChooseSetupRepositoryCommand::class)]
final class ChooseSetupRepositoryTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_without_a_repository_service_nothing_is_cloned_and_the_run_stays(): void
    {
        $run = $this->journal->welcomeRunAtRepository();

        try {
            $this->journal->asOwner(
                new ChooseSetupRepositoryCommand($run->id, revision: 3, repositoryId: '9000', fullName: 'octo-owner/shop'),
            );
            $this->fail('The choice went through without a repository service.');
        } catch (ProjectFolderRefused $refusal) {
            $this->assertEquals(ProjectFolderRefused::repositoriesUnavailable(), $refusal);
        }

        $this->assertSame(['repository', 3], [$run->refresh()->step_key, $run->revision]);
    }

    public function test_a_page_showing_an_older_revision_is_refused(): void
    {
        $run = $this->journal->welcomeRunAtRepository();

        $this->expectExceptionObject(SetupRefused::changedMeanwhile());

        $this->journal->asOwner(
            new ChooseSetupRepositoryCommand($run->id, revision: 2, repositoryId: '9000', fullName: 'octo-owner/shop'),
        );
    }
}
