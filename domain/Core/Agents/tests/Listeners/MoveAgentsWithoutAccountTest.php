<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\Accounts\Commands\DeleteAccount\DeleteAccountCommand;
use App\Engine\Drivers\Accounts\Commands\ShareAccount\ShareAccountCommand;
use App\Engine\Drivers\Accounts\Events\AccountUsageRecorded;
use App\Engine\Drivers\Accounts\LoginFileWriter;
use App\Engine\Options\Some;
use Domain\Core\Agents\Listeners\MoveAgentsWithoutAccount;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(MoveAgentsWithoutAccount::class)]
final class MoveAgentsWithoutAccountTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;

    public function test_the_agents_of_a_removed_account_go_on_with_another_one_and_keep_their_sessions(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $agent = $this->agentOn($accountId);
        $nextId = $this->codexAccount('Home');
        $docker = new SeenDocker();

        $this->app->instance(DockerService::class, $docker);

        $logins = $this->app->make(LoginFileWriter::class);

        File::put($logins->sessionsPathOf($accountId).'/session.jsonl', 'a session');

        $this->dispatch(new DeleteAccountCommand($accountId));

        $this->assertDatabaseHas('agents', [
            'id' => $agent->id,
            'account_id' => $nextId,
        ]);

        $this->assertEquals([
            Mount::readOnly($logins->sessionsPathOf($accountId), '/source'),
            Mount::writable($logins->sessionsPathOf($nextId), '/target'),
        ], $docker->startedContainers[0]->mounts);

        $this->assertTrue($docker->startedContainers[0]->isOffline);
        $this->assertFalse($logins->hasLogin($accountId, new CodexAccountProvider()));
    }

    public function test_agents_left_without_an_account_go_on_with_the_next_one_that_is_connected(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $agent = $this->agentOn($accountId);

        $this->dispatch(new DeleteAccountCommand($accountId));

        $nextId = $this->codexAccount('New login');

        $this->assertDatabaseHas('agents', [
            'id' => $agent->id,
            'account_id' => $nextId,
        ]);
    }

    public function test_an_agent_goes_only_to_an_account_of_its_provider_that_its_user_may_use(): void
    {
        $user = $this->actor();
        $accountId = $this->codexAccount('Work');
        $agent = $this->agentOn($accountId);

        $this->heldAccount(new ClaudeAccountProvider(), 'Another provider');

        $otherId = $this->asActor($this->newActor(), function (): string {
            $id = $this->codexAccount('Of somebody else');

            $this->dispatch(new ShareAccountCommand($id, isAllowed: false));

            return $id;
        });

        $agentReads = $this->queriesOn('agents', fn () => $this->dispatch(new DeleteAccountCommand($accountId)));

        $this->assertDatabaseHas('agents', [
            'id' => $agent->id,
            'account_id' => $accountId,
        ]);

        $readsWhole = array_filter(
            $agentReads,
            static fn (string $sql): bool => str_starts_with($sql, 'select * from "agents"')
                && ! str_contains($sql, '"owner_actor_id" in'),
        );

        $this->assertSame([], $readsWhole);

        $this->dispatch(new ShareAccountCommand($otherId, isAllowed: true, userId: new Some($user->actorId())));

        $this->assertDatabaseHas('agents', [
            'id' => $agent->id,
            'account_id' => $otherId,
        ]);
    }

    public function test_the_usage_of_an_account_looks_for_no_agents(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');

        DB::enableQueryLog();

        event(new AccountUsageRecorded($accountId, new CodexAccountProvider(), usedTokens: 100));

        $this->assertSame([], preg_grep('/from "agents"/', array_column(DB::getQueryLog(), 'query')));
    }
}
