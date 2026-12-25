<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Records\Exceptions\RecordMissing;
use Domain\Integrations\Commands\ChooseProjectGithubAccount\ChooseProjectGithubAccountCommand;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Events\ProjectGithubAccountChosen;
use Domain\Integrations\Exceptions\RepositoryImportRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[CommandTest(ChooseProjectGithubAccountCommand::class)]
final class ChooseProjectGithubAccountTest extends EngineTestCase
{
    use SeedsIntegrations;

    /**
     * The migration that gives each project the account it came in with.
     */
    private const string MIGRATION = 'domain/Integrations/database/migrations/2027_01_09_170100_create_project_github_accounts_table.php';

    /**
     * The migration that keeps the server with that account.
     */
    private const string SERVER_MIGRATION = 'domain/Integrations/database/migrations/'
        .'2027_02_02_110000_keep_the_server_of_a_repository.php';

    public function test_a_project_gets_another_account_of_the_user_for_the_same_repository(): void
    {
        $projectId = $this->failedImport()->projectId->get();
        $second = $this->namedAccount($this->current()->actor(), 'Build checker', 'a-second-fake-token');

        $this->recordEvents();

        $chosen = $this->dispatch(new ChooseProjectGithubAccountCommand($second->id, $projectId));

        $this->assertSame($second->id, $chosen->accountId->get());
        $this->assertSame(self::READABLE_REPOSITORY, $chosen->repository);
        $this->assertDatabaseCount('project_github_accounts', 1);
        $this->assertRaised(ProjectGithubAccountChosen::class);
    }

    public function test_the_account_of_another_user_is_refused(): void
    {
        $projectId = $this->failedImport()->projectId->get();
        $another = $this->connectedAccount($this->newActor());

        $this->expectException(RecordMissing::class);

        $this->dispatch(new ChooseProjectGithubAccountCommand($another->id, $projectId));
    }

    public function test_an_account_that_cannot_read_the_repository_is_refused(): void
    {
        $import = $this->failedImport();
        $projectId = $import->projectId->get();
        $account = IntegrationAccount::query()->connectedToGithub($this->current()->actor())->sole();

        $this->seedAsCommand(
            static fn () => ProjectGithubAccount::create($account, $projectId, 'octo-test/out-of-reach'),
        );

        $this->expectException(RepositoryImportRefused::class);

        $this->dispatch(new ChooseProjectGithubAccountCommand($account->id, $projectId));
    }

    #[WritesRecords('the account of a project as an older version kept it')]
    public function test_a_project_from_before_the_choice_keeps_the_account_it_came_in_with(): void
    {
        $projectId = $this->failedImport()->projectId->get();
        $kept = DB::table('project_github_accounts')->where('project_id', $projectId)->sole();

        Schema::drop('project_github_accounts');

        $migration = require base_path(self::MIGRATION);

        $migration->up();

        DB::table('project_github_accounts')->update(['repository' => Str::title(self::READABLE_REPOSITORY)]);

        $server = require base_path(self::SERVER_MIGRATION);

        $server->up();

        $this->assertDatabaseHas('project_github_accounts', [
            'project_id' => $projectId,
            'account_id' => $kept->account_id,
            'repository' => Str::title(self::READABLE_REPOSITORY),
            'host' => 'github.com',
        ]);

        foreach (['github.com' => 1, 'git.example.com' => 0] as $host => $count) {
            $address = RepositoryAddress::on($host, self::READABLE_REPOSITORY)->get();

            $this->assertSame($count, ProjectGithubAccount::query()->forRepository($address)->count(), $host);
        }
    }
}
