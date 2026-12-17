<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Codex\Model;
use App\Drivers\Codex\TerminalDriver;
use App\Engine\Bus\CommandBus;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\CurrentInbox;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\ProfilesDomain;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsApi;
use Domain\Terminals\Commands\StartTerminalSession\StartTerminalSessionCommand;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Menus\ProfileMenu;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Validation\ValidationException;
use PhpOption\None;
use PhpOption\Some;

#[CommandTest(StartTerminalSessionCommand::class)]
final class StartTerminalSessionTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * The token.
     */
    private const string TOKEN = 'a-terminal-token';

    /**
     * The local account.
     */
    private const string LOCAL_ACCOUNT = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    /**
     * The start.
     */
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

        $chat = TerminalChat::query()->ofRun($run->id)->firstOrFail();

        $this->assertSame(InboxSubject::of($chat->inbox_id), $run->subject);

        $this->assertDatabaseHas('driver_runs', ['id' => $run->id, 'working_folder' => '/projects/journal']);

        $source = RecordReference::to(Inbox::class, $chat->inbox_id);
        $target = RecordReference::to(Project::class, $chat->project_id);

        $this->assertDatabaseHas('record_links', [
            'source_type' => $source->type,
            'source_id' => $source->id,
            'target_type' => $target->type,
            'target_id' => $target->id,
        ]);

        $this->assertSame([
            __('agents.model.agent.default_local_name', ['number' => $created->number]),
            'Grace',
            TerminalDriver::class,
            Model::Luna,
        ], [
            $created->name,
            Inbox::query()->findOrFail($chat->inbox_id)->label,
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

    public function test_the_agent_of_the_terminal_chat_finds_its_chat_from_its_run(): void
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

        $command = new StartTerminalSessionCommand($project->id, $data, DriverRun::hashOf(self::TOKEN), new CodexAccountProvider(), self::LOCAL_ACCOUNT, self::chat(), None::create());

        $run = $this->dispatch($command);
        $chat = TerminalChat::query()->ofRun($run->id)->firstOrFail();

        $this->app->make(CurrentRun::class)->enter(DriverRun::query()->findOrFail($run->id));

        $inboxId = $this->asActor($run->actorId, fn (): string => $this->app->make(CurrentInbox::class)->id()->get());

        $this->assertSame($chat->inbox_id, $inboxId);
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

    public function test_the_chat_runs_on_the_account_chosen_of_two_and_the_owner_still_gets_a_local_account(): void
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
        $this->assertDatabaseHas('accounts', ['id' => self::LOCAL_ACCOUNT]);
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

    public function test_the_agent_works_on_the_profile_chosen_in_the_terminal(): void
    {
        $this->actor();

        $profile = $this->workerProfile();

        $chat = CreateTerminalChatData::from([
            'startCode' => self::START,
            'tabChoices' => [
                ProfileMenu::KEY => $profile->id,
            ],
        ]);

        $run = $this->dispatch($this->startCommand($chat));

        $this->assertSame($profile->id, $this->domain(ProfilesApi::class)->ofAgent($run->actorId)->get()->id);
    }

    public function test_without_profiles_the_terminal_starts_on_no_profile(): void
    {
        $this->actor();

        $profile = $this->workerProfile();

        $chat = CreateTerminalChatData::from([
            'startCode' => self::START,
            'tabChoices' => [
                ProfileMenu::KEY => $profile->id,
            ],
        ]);

        $domains = array_diff(config('journal.domains'), [ProfilesDomain::class]);

        config(['journal.domains' => array_values($domains)]);

        $this->app->forgetInstance(DomainRegistry::class);
        $this->app->forgetInstance(CommandBus::class);

        $run = $this->dispatch($this->startCommand($chat));

        $this->assertDatabaseHas('driver_runs', ['id' => $run->id]);
        $this->assertTrue($this->domain(ProfilesApi::class)->ofAgent($run->actorId)->isEmpty());
    }

    /**
     * A profile users can choose.
     */
    private function workerProfile(): ProfileResource
    {
        return $this->domain(ProfilesApi::class)->create(CreateProfileData::from([
            'name' => 'Worker',
            'program' => 'codex',
            'model' => 'gpt-6-luna',
            'brief' => 'Write the code the task asks for.',
        ]));
    }

    /**
     * The start of a Codex terminal in a new project, with the chat's values.
     */
    private function startCommand(CreateTerminalChatData $chat): StartTerminalSessionCommand
    {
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

        return new StartTerminalSessionCommand(
            $project->id,
            $data,
            DriverRun::hashOf(self::TOKEN),
            new CodexAccountProvider(),
            self::LOCAL_ACCOUNT,
            $chat,
            None::create(),
        );
    }
}
