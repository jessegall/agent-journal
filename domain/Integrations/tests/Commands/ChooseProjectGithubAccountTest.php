<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Git\RepositoryAddress;
use Domain\Integrations\Commands\ChooseProjectGithubAccount\ChooseProjectGithubAccountCommand;
use Domain\Integrations\Commands\KeepProjectGithubAccount\KeepProjectGithubAccountCommand;
use Domain\Integrations\Enums\CheckRefusal;
use Domain\Integrations\Events\ProjectGithubAccountChosen;
use Domain\Integrations\Jobs\ChooseAccountForProject;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ChooseProjectGithubAccountCommand::class)]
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

    public function test_a_late_success_does_not_replace_the_latest_choice(): void
    {
        $projectId = $this->failedImport()->projectId->get();
        $first = $this->namedAccount($this->current()->actor(), 'First', 'first-token');
        $second = $this->namedAccount($this->current()->actor(), 'Second', 'second-token');
        $actorId = $this->current()->actor()->actorId();

        $this->dispatch(new ChooseProjectGithubAccountCommand($first->id, $projectId));
        $firstId = ProjectGithubAccount::query()->forProject($projectId)->sole()->choice_id->get();
        $this->dispatch(new ChooseProjectGithubAccountCommand($second->id, $projectId));
        $secondId = ProjectGithubAccount::query()->forProject($projectId)->sole()->choice_id->get();
        $this->app->call([new ChooseAccountForProject($second->id, $projectId, $actorId, $secondId), 'handle']);
        $this->dispatch(new KeepProjectGithubAccountCommand($first->id, $projectId, self::READABLE_REPOSITORY, $firstId));

        $this->assertDatabaseHas('project_github_accounts', ['project_id' => $projectId, 'account_id' => $second->id]);
    }

    public function test_a_late_refusal_does_not_mark_the_latest_choice(): void
    {
        $projectId = $this->failedImport()->projectId->get();
        $first = $this->namedAccount($this->current()->actor(), 'First', 'first-token');
        $second = $this->namedAccount($this->current()->actor(), 'Second', 'second-token');
        $actorId = $this->current()->actor()->actorId();

        $this->dispatch(new ChooseProjectGithubAccountCommand($first->id, $projectId));
        $firstId = ProjectGithubAccount::query()->forProject($projectId)->sole()->choice_id->get();
        $this->dispatch(new ChooseProjectGithubAccountCommand($second->id, $projectId));
        $secondId = ProjectGithubAccount::query()->forProject($projectId)->sole()->choice_id->get();
        $this->app->call([new ChooseAccountForProject($second->id, $projectId, $actorId, $secondId), 'handle']);
        (new ChooseAccountForProject($first->id, $projectId, $actorId, $firstId))->failed();

        $this->assertDatabaseHas('project_github_accounts', [
            'project_id' => $projectId,
            'account_id' => $second->id,
            'refusal' => null,
        ]);
    }

    public function test_a_project_gets_another_account_of_the_user_for_the_same_repository(): void
    {
        $projectId = $this->failedImport()->projectId->get();
        $second = $this->namedAccount($this->current()->actor(), 'Build checker', 'a-second-fake-token');

        $this->recordEvents();

        $this->chooseAccount($second->id, $projectId);

        $this->assertDatabaseHas('project_github_accounts', [
            'project_id' => $projectId,
            'account_id' => $second->id,
            'repository' => self::READABLE_REPOSITORY,
            'refusal' => null,
        ]);

        $this->assertDatabaseCount('project_github_accounts', 1);
        $this->assertRaised(ProjectGithubAccountChosen::class);
    }

    public function test_the_account_of_another_user_is_chosen_too(): void
    {
        $projectId = $this->failedImport()->projectId->get();
        $another = $this->namedAccount($this->newActor(), 'Build checker', 'a-second-fake-token');

        $this->chooseAccount($another->id, $projectId);

        $this->assertDatabaseHas('project_github_accounts', [
            'project_id' => $projectId,
            'account_id' => $another->id,
        ]);
    }

    public function test_an_account_that_cannot_read_the_repository_is_refused(): void
    {
        $import = $this->failedImport();
        $projectId = $import->projectId->get();
        $account = IntegrationAccount::query()->connectedToGithub($this->current()->actor())->sole();

        $this->seedAsCommand(
            static fn () => ProjectGithubAccount::create($account, $projectId, 'octo-test/out-of-reach'),
        );

        $this->chooseAccount($account->id, $projectId);

        $this->assertDatabaseHas('project_github_accounts', [
            'project_id' => $projectId,
            'refusal' => CheckRefusal::Unreadable->value,
        ]);

        $text = CheckRefusal::Unreadable->words('octo-test/out-of-reach');

        $this->get("/projects/{$projectId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sections.notices', fn (Collection $notices): bool => $notices->contains('text', $text)));
    }

    public function test_the_request_asks_github_nothing_and_leaves_the_check_to_a_worker(): void
    {
        $projectId = $this->failedImport()->projectId->get();
        $second = $this->namedAccount($this->current()->actor(), 'Build checker', 'a-second-fake-token');

        $asked = Http::recorded()->count();

        $this->dispatch(new ChooseProjectGithubAccountCommand($second->id, $projectId));

        Http::assertSentCount($asked);
        Bus::assertDispatched(ChooseAccountForProject::class);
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

        $pending = require base_path('domain/Integrations/database/migrations/2027_03_04_100000_keep_pending_project_account_choices.php');
        $pending->up();

        $this->assertDatabaseHas('project_github_accounts', [
            'project_id' => $projectId,
            'account_id' => $kept->account_id,
            'repository' => Str::title(self::READABLE_REPOSITORY),
            'host' => 'github.com',
        ]);

        foreach ([
            'github.com' => 1,
            'git.example.com' => 0,
        ] as $host => $count) {
            $address = RepositoryAddress::on($host, self::READABLE_REPOSITORY)->get();

            $this->assertSame($count, ProjectGithubAccount::query()->forRepository($address)->count(), $host);
        }
    }
}
