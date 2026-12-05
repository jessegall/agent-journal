<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Machinery;

use App\Setups\Commands\ChooseSetupRepository\ChooseSetupRepositoryCommand;
use Domain\Integrations\Jobs\CloneGithubRepository;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Support\GithubRepositoryAccounts;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtures;
use Domain\Integrations\Tests\TestCase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;

#[TestsMachinery(GithubRepositoryAccounts::class)]
final class GithubRepositoryAccountsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_repository_picked_on_the_setup_is_cloned_and_the_run_moves_on(): void
    {
        Queue::fake();
        $run = $this->journal->welcomeRunAtRepository();
        $this->journal->fixtures(IntegrationFixtures::class)->githubAccount('Owner');

        $this->journal->asOwner(new ChooseSetupRepositoryCommand($run->id, 3, '9000', 'octo-owner/shop'));

        $import = GithubImport::query()->acrossActors()->sole();
        $this->assertSame(['projects-connected', 4], [$run->refresh()->step_key, $run->revision]);
        $this->assertSame('octo-owner/shop', $import->full_name);
        Queue::assertPushed(CloneGithubRepository::class);
    }
}
