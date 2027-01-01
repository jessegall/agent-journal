<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Codex\Model;
use App\Drivers\Codex\TerminalDriver;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\CurrentInbox;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\RegisterTerminalSession\RegisterTerminalSessionCommand;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Data\TerminalAgentData;
use Domain\Terminals\Exceptions\TerminalRegistrationRefused;
use Domain\Terminals\Menus\ProfileMenu;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(RegisterTerminalSessionCommand::class)]
final class RegisterTerminalSessionTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string TOKEN = 'a-terminal-token';

    private const string START = 'a1b2c3';

    public function test_the_terminal_gets_an_agent_and_a_run_that_works_in_the_project(): void
    {
        $owner = $this->actor();

        $project = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );

        $command = new RegisterTerminalSessionCommand(
            $project->id,
            TerminalAgentData::new('Grace', 'gpt-6-luna', 'low'),
            DriverRun::hashOf(self::TOKEN),
            new CodexAccountProvider(),
            self::chat(),
        );

        $run = $this->dispatch($command);

        $created = $this->domain(AgentsApi::class)
            ->findMany(AgentFilters::forActors($run->actorId))
            ->sole();

        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->assertSame(InboxSubject::of($chat->inbox_id), $run->subject);

        $this->assertDatabaseHas('driver_runs', [
            'id' => $run->id,
            'working_folder' => '/projects/journal',
        ]);

        $source = RecordReference::to(Inbox::class, $chat->inbox_id);
        $target = RecordReference::to(Project::class, $chat->project_id);

        $this->assertDatabaseHas('record_links', [
            'source_type' => $source->type,
            'source_id' => $source->id,
            'target_type' => $target->type,
            'target_id' => $target->id,
        ]);

        $this->assertMatchesRegularExpression('/^\w+ \w+$/', $created->name);

        $this->assertSame(['Grace', TerminalDriver::class, Model::Luna], [
            Inbox::query()->findOrFail($chat->inbox_id)->label,
            $created->driver,
            $created->model,
        ]);

        $local = Account::query()->localOf($owner->actorId(), new CodexAccountProvider())->sole();

        $this->assertSame($local->id, $created->accountId);
    }

    public function test_an_account_that_stays_where_it_was_made_gives_way_to_the_sign_in_of_the_machine(): void
    {
        $owner = $this->actor();

        $project = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );

        $bound = array_filter(
            $this->domain(AccountProviderRegistry::class)->all(),
            static fn (AccountProvider $provider): bool => ! $provider->signIn()->worksOnOtherMachines(),
        );

        $this->assertNotEmpty($bound);

        foreach (array_values($bound) as $index => $provider) {
            $heldId = $this->heldAccount($provider, "Work {$provider->label()}");
            $models = $provider->models();

            $command = new RegisterTerminalSessionCommand(
                $project->id,
                TerminalAgentData::new('Grace', $models->all()[0]->key(), $models->defaultEffortKey()),
                DriverRun::hashOf("token {$provider->key()}"),
                $provider,
                CreateTerminalChatData::new("d4e5f{$index}"),
                new Some($heldId),
            );

            $run = $this->dispatch($command);

            $local = Account::query()->localOf($owner->actorId(), $provider)->sole();
            $agent = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($run->actorId))->sole();

            $this->assertSame($local->id, $agent->accountId);
        }
    }

    public function test_the_agent_of_the_terminal_chat_finds_its_chat_from_its_run(): void
    {
        $owner = $this->actor();

        $project = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );

        $command = new RegisterTerminalSessionCommand(
            $project->id,
            TerminalAgentData::new('Grace', 'gpt-6-luna', 'low'),
            DriverRun::hashOf(self::TOKEN),
            new CodexAccountProvider(),
            self::chat(),
        );

        $run = $this->dispatch($command);
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->app->make(CurrentRun::class)->enter(DriverRun::query()->findOrFail($run->id)->asResource());

        $inboxId = $this->asActor($run->actorId, fn (): string => $this->app->make(CurrentInbox::class)->id()->get());

        $this->assertSame($chat->inbox_id, $inboxId);
    }

    public function test_the_chat_holds_the_agent_and_the_owner_in_one_inbox_and_the_same_start_gives_the_same_run(): void
    {
        $owner = $this->actor();

        $project = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );

        $command = new RegisterTerminalSessionCommand(
            $project->id,
            TerminalAgentData::new('Grace', 'gpt-6-luna', 'low'),
            DriverRun::hashOf(self::TOKEN),
            new CodexAccountProvider(),
            self::chat(),
        );

        $first = $this->dispatch($command);
        $again = $this->dispatch($command);

        $chat = TerminalChat::query()->withStartCode(self::START)->firstOrFail();

        $members = $this->domain(InboxesApi::class)
            ->findMany(InboxFilters::all()->withMembers()->only($chat->inbox_id))
            ->sole()
            ->memberActorIds();

        sort($members);

        $expected = [$owner->actorId(), $first->actorId];

        sort($expected);

        $this->assertSame($first->id, $again->id);
        $this->assertSame(1, TerminalChat::query()->count());
        $this->assertSame($project->id, $chat->project_id);
        $this->assertSame($expected, $members);
    }

    public function test_a_start_code_sent_again_with_another_token_or_other_choices_gives_no_run(): void
    {
        $this->actor();
        $projectId = $this->journalProject()->id;
        $first = $this->dispatch(self::startIn($projectId));

        $this->assertStartRefused(self::startIn($projectId, token: 'another-token'));
        $this->assertStartRefused(self::startIn($projectId, name: 'Ada'));

        $chat = TerminalChat::query()->sole();

        $this->assertSame($first->id, $chat->driver_run_id);
        $this->assertDatabaseCount('driver_runs', 1);
        $this->assertDatabaseCount('agents', 1);
    }

    #[WritesRecords('A chat that is stored between the look and the write of the same registration.')]
    public function test_the_same_registration_sent_twice_at_once_makes_one_chat(): void
    {
        $this->actor();
        $projectId = $this->journalProject()->id;
        $first = $this->dispatch(self::startIn($projectId));
        $startCode = TerminalChat::query()->sole()->start_code;

        // The second one looks before the chat of the first is there, and writes after it.
        DB::table('terminal_chats')->update(['start_code' => 'not-there-yet']);

        DB::listen(static function (QueryExecuted $query) use ($startCode): void {
            if (str_starts_with($query->sql, 'select') && str_contains($query->sql, '"start_code" =')) {
                DB::table('terminal_chats')->update(['start_code' => $startCode]);
            }
        });

        // The bus does a command again that the unique index refused.
        $this->assertThrows(
            fn () => $this->dispatch(self::startIn($projectId)),
            UniqueConstraintViolationException::class,
        );

        DB::table('terminal_chats')->update(['start_code' => $startCode]);

        $this->assertSame($first->id, $this->dispatch(self::startIn($projectId))->id);
        $this->assertDatabaseCount('driver_runs', 1);
        $this->assertDatabaseCount('agents', 1);
    }

    public function test_the_start_code_of_someone_else_gives_no_run(): void
    {
        $this->actor();
        $projectId = $this->journalProject()->id;
        $this->dispatch(self::startIn($projectId));

        $this->actor();

        $this->assertStartRefused(self::startIn($projectId));
    }

    public function test_a_start_whose_terminal_is_gone_gives_no_run_of_a_chat_that_ended(): void
    {
        $this->actor();
        $projectId = $this->journalProject()->id;
        $this->dispatch(self::startIn($projectId));

        $this->dispatch(new DisconnectTerminalChatCommand(TerminalChat::query()->sole()->id));

        $this->assertStartRefused(self::startIn($projectId));
    }

    #[WritesRecords('A chat from before the journal kept what its terminal registered with.')]
    public function test_a_start_of_before_the_journal_kept_registrations_gives_no_run(): void
    {
        $this->actor();
        $projectId = $this->journalProject()->id;
        $this->dispatch(self::startIn($projectId));

        DB::table('terminal_chats')->update([
            'registration_digest' => null,
            'registered_run_id' => null,
        ]);

        $this->assertStartRefused(self::startIn($projectId));
    }

    /**
     * The project the terminals of these tests start in.
     */
    private function journalProject(): ProjectResource
    {
        return $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );
    }

    /**
     * What a terminal registers with, always by the same start code.
     */
    private static function startIn(
        string $projectId,
        string $token = self::TOKEN,
        string $name = 'Grace',
    ): RegisterTerminalSessionCommand {
        return new RegisterTerminalSessionCommand(
            $projectId,
            TerminalAgentData::new($name, 'gpt-6-luna', 'low'),
            DriverRun::hashOf($token),
            new CodexAccountProvider(),
            self::chat(),
        );
    }

    /**
     * Asserts that the journal refuses the start code as used.
     */
    private function assertStartRefused(RegisterTerminalSessionCommand $command): void
    {
        $this->assertThrows(fn () => $this->dispatch($command), TerminalRegistrationRefused::class);
    }

    /**
     * The chat's start code, with nothing chosen on the start screen.
     */
    private static function chat(): CreateTerminalChatData
    {
        return CreateTerminalChatData::new(self::START);
    }

    public function test_the_chat_runs_on_the_account_chosen_of_two_and_the_owner_still_gets_a_local_account(): void
    {
        $owner = $this->actor();

        $chosen = $this->heldAccount(new ClaudeAccountProvider(), 'Work');

        $this->heldAccount(new ClaudeAccountProvider(), 'Personal');

        $project = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );

        $command = new RegisterTerminalSessionCommand(
            $project->id,
            TerminalAgentData::new('Grace', 'haiku', 'low'),
            DriverRun::hashOf(self::TOKEN),
            new ClaudeAccountProvider(),
            self::chat(),
            new Some($chosen),
        );

        $run = $this->dispatch($command);

        $agent = $this->domain(AgentsApi::class)
            ->findMany(AgentFilters::forActors($run->actorId))
            ->sole();

        $this->assertSame($chosen, $agent->accountId);

        $hasLocal = Account::query()->localOf($owner->actorId(), new ClaudeAccountProvider())->exists();

        $this->assertTrue($hasLocal);
    }

    public function test_an_account_of_another_driver_is_refused(): void
    {
        $this->actor();

        $codex = $this->codexAccount('Work');

        $project = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );

        $command = new RegisterTerminalSessionCommand(
            $project->id,
            self::agentData(),
            DriverRun::hashOf(self::TOKEN),
            new ClaudeAccountProvider(),
            self::chat(),
            new Some($codex),
        );

        $this->expectException(ValidationException::class);

        $this->dispatch($command);
    }

    /**
     * The agent a chat starts with.
     */
    private static function agentData(): TerminalAgentData
    {
        return TerminalAgentData::new('Grace', 'gpt-6-luna', 'low');
    }

    public function test_the_agent_works_on_the_profile_chosen_in_the_terminal(): void
    {
        $this->actor();

        $profile = $this->workerProfile();

        $chat = CreateTerminalChatData::new(self::START, [ProfileMenu::KEY => $profile->id]);

        $run = $this->dispatch($this->startCommand($chat));

        $this->assertSame($profile->id, Profile::query()->forAgent($run->actorId)->sole()->id);
    }

    /**
     * A profile users can choose.
     */
    private function workerProfile(): ProfileResource
    {
        return $this->dispatch(
            new CreateProfileCommand(
                CreateProfileData::new(
                    name: 'Worker',
                    driver: new CodexAccountProvider(),
                    model: 'gpt-6-luna',
                    brief: 'Write the code the task asks for.',
                ),
            ),
        );
    }

    /**
     * The start of a Codex terminal in a new project, with the chat's values.
     */
    private function startCommand(CreateTerminalChatData $chat): RegisterTerminalSessionCommand
    {
        $project = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );

        return new RegisterTerminalSessionCommand(
            $project->id,
            TerminalAgentData::new('Grace', 'gpt-6-luna', 'low'),
            DriverRun::hashOf(self::TOKEN),
            new CodexAccountProvider(),
            $chat,
        );
    }
}
