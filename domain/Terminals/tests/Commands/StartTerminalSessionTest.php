<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Codex\Model;
use App\Drivers\Codex\TerminalDriver;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\ProjectsApi;
use Domain\Terminals\Commands\StartTerminalSession\StartTerminalSessionCommand;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Validation\ValidationException;
use PhpOption\None;
use PhpOption\Some;

#[Tests(StartTerminalSessionCommand::class)]
final class StartTerminalSessionTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string TOKEN = 'a-terminal-token';

    private const string LOCAL_ACCOUNT = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    private const string START = 'a1b2c3';

    public function test_the_terminal_gets_an_agent_and_a_run_that_works_in_the_project(): void
    {
        $owner = $this->actor();

        $project = $this->domain(ProjectsApi::class)->create(CreateProjectData::from([
            'name' => 'Journal',
            'folder' => '/projects/journal',
        ]));

        $data = CreateAgentData::from([
            'name' => 'Grace',
            'driver' => TerminalDriver::class,
            'model' => 'gpt-6-luna',
            'effort' => 'low',
        ]);

        $tokenHash = DriverRun::hashOf(self::TOKEN);
        $command = new StartTerminalSessionCommand($project->id, $data, $tokenHash, new CodexAccountProvider(), self::LOCAL_ACCOUNT, self::chat(), None::create());

        $run = $this->dispatch($command);

        $created = $this->domain(AgentsApi::class)->forActor($this->domain(ActorsApi::class)->findOrFail($run->actorId))->get();

        $this->assertSame("project:{$project->id}", $run->subject);

        $this->assertDatabaseHas('driver_runs', ['id' => $run->id, 'working_folder' => '/projects/journal']);

        $this->assertSame([
            'Grace',
            TerminalDriver::class,
            Model::Luna,
        ], [
            $created->name,
            $created->driver,
            $created->model,
        ]);

        $this->assertSame(self::LOCAL_ACCOUNT, $created->account_id);

        $this->assertDatabaseHas('accounts', [
            'id' => self::LOCAL_ACCOUNT,
            'actor_id' => $owner->getKey(),
            'provider' => 'codex',
        ]);
    }

    public function test_the_chat_holds_the_agent_and_the_owner_in_one_inbox_and_the_same_start_gives_the_same_run(): void
    {
        $owner = $this->actor();

        $project = $this->domain(ProjectsApi::class)->create(CreateProjectData::from([
            'name' => 'Journal',
            'folder' => '/projects/journal',
        ]));

        $data = CreateAgentData::from([
            'name' => 'Grace',
            'driver' => TerminalDriver::class,
            'model' => 'gpt-6-luna',
            'effort' => 'low',
        ]);

        $tokenHash = DriverRun::hashOf(self::TOKEN);
        $command = new StartTerminalSessionCommand($project->id, $data, $tokenHash, new CodexAccountProvider(), self::LOCAL_ACCOUNT, self::chat(), None::create());

        $first = $this->dispatch($command);
        $again = $this->dispatch($command);

        $chat = TerminalChat::query()->withStartCode(self::START)->firstOrFail();
        $members = $this->domain(InboxesApi::class)->memberIdsOf($chat->inbox_id);

        sort($members);

        $expected = [
            $owner->getKey(),
            $first->actorId,
        ];

        sort($expected);

        $this->assertSame($first->id, $again->id);
        $this->assertSame(1, TerminalChat::query()->count());
        $this->assertSame($project->id, $chat->project_id);
        $this->assertSame($expected, $members);
    }

    /**
     * The chat's start code, with nothing chosen on the start screen.
     */
    private static function chat(): CreateTerminalChatData
    {
        return CreateTerminalChatData::from(['startCode' => self::START]);
    }

    public function test_the_chat_runs_on_the_account_chosen_of_two_of_one_program(): void
    {
        $this->actor();

        $chosen = $this->codexAccount('Work');

        $this->codexAccount('Personal');

        $project = $this->domain(ProjectsApi::class)->create(CreateProjectData::from([
            'name' => 'Journal',
            'folder' => '/projects/journal',
        ]));

        $tokenHash = DriverRun::hashOf(self::TOKEN);
        $command = new StartTerminalSessionCommand($project->id, self::agentData(), $tokenHash, new CodexAccountProvider(), self::LOCAL_ACCOUNT, self::chat(), new Some($chosen));

        $run = $this->dispatch($command);

        $agent = $this->domain(AgentsApi::class)->forActor($this->domain(ActorsApi::class)->findOrFail($run->actorId))->get();

        $this->assertSame($chosen, $agent->account_id);
        $this->assertDatabaseMissing('accounts', ['id' => self::LOCAL_ACCOUNT]);
    }

    public function test_an_account_of_another_program_is_refused(): void
    {
        $this->actor();

        $codex = $this->codexAccount('Work');

        $project = $this->domain(ProjectsApi::class)->create(CreateProjectData::from([
            'name' => 'Journal',
            'folder' => '/projects/journal',
        ]));

        $tokenHash = DriverRun::hashOf(self::TOKEN);
        $command = new StartTerminalSessionCommand($project->id, self::agentData(), $tokenHash, new ClaudeAccountProvider(), self::LOCAL_ACCOUNT, self::chat(), new Some($codex));

        $this->expectException(ValidationException::class);

        $this->dispatch($command);
    }

    /**
     * The agent a chat starts with.
     */
    private static function agentData(): CreateAgentData
    {
        return CreateAgentData::from([
            'name' => 'Grace',
            'driver' => TerminalDriver::class,
            'model' => 'gpt-6-luna',
            'effort' => 'low',
        ]);
    }
}
