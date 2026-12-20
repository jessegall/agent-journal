<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Codex\Effort;
use App\Drivers\Codex\Model;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Records\LinkReader;
use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Data\FirstMessageData;
use Domain\Chat\Events\ChatStartedInProject;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Contracts\HiddenProfile;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Queue;
use Override;

#[CommandTest(CreateChatCommand::class)]
final class CreateChatTest extends EngineTestCase
{
    use SeedsProfiles;

    private const string ACCOUNT = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    private const string LABEL = 'Fix the login';

    public function test_a_chat_is_an_agent_on_the_chosen_account_and_an_inbox_between_the_actor_and_it(): void
    {
        $viewer = $this->actor();

        $this->account();

        $data = CreateChatData::new(self::LABEL, 'gpt-6-luna', 'high');

        $created = $this->dispatch(new CreateChatCommand(self::ACCOUNT, $data));

        $chat = $this->domain(InboxesApi::class)->findOrFail($created->inbox->id);
        $agent = Agent::query()->firstOrFail();

        $this->assertSame(self::LABEL, $chat->label);

        $expected = [$viewer->actorId(), $agent->actor_id];
        $actual = $this->domain(InboxesApi::class)->findOrFail($chat->id, InboxFilters::all()->withMembers())->memberActorIds();

        $this->assertEqualsCanonicalizing(
            $expected,
            $actual,
        );

        $this->assertSame([new CodexAccountProvider()->agentDriver(), Model::Luna, Effort::High], [
            $agent->driver,
            $agent->model,
            $agent->effort,
        ]);
    }

    public function test_a_chat_in_a_project_starts_its_agent_there_in_the_folder_chosen(): void
    {
        $this->actor();
        $this->recordEvents();

        $this->account();

        $data = CreateChatData::new(self::LABEL, 'gpt-6-luna', 'high', 'separate-copy');

        $this->dispatch(new CreateChatCommand(self::ACCOUNT, $data, new Some('01JPROJECT')));

        $agentActorId = Agent::query()->firstOrFail()->actor_id;

        $this->assertRaised(ChatStartedInProject::class, fn (
            ChatStartedInProject $event,
        ): bool => $event->agentActorId === $agentActorId
            && $event->project === '01JPROJECT'
            && $event->folder->select('separate-copy')->isDefined());
    }

    public function test_a_chat_without_a_project_starts_its_agent_nowhere(): void
    {
        $this->actor();
        $this->recordEvents();

        $this->account();

        $data = CreateChatData::new(self::LABEL, 'gpt-6-luna', 'high');

        $this->dispatch(new CreateChatCommand(self::ACCOUNT, $data));

        $this->assertNotRaised(ChatStartedInProject::class);
    }

    public function test_a_chat_on_an_unknown_account_is_refused_and_creates_nothing(): void
    {
        $data = CreateChatData::new(self::LABEL, 'gpt-6-luna', 'high');

        $actor = $this->actor();

        $this->assertThrows(
            fn () => $this->dispatch(new CreateChatCommand(self::ACCOUNT, $data)),
            ModelNotFoundException::class,
        );

        $this->assertCount(0, $this->domain(AgentsApi::class)->paginate(1, AgentFilters::all()));
        $this->assertCount(0, $this->domain(InboxesApi::class)->findMany(InboxFilters::forActor($actor)));
    }

    public function test_the_agent_works_by_the_chosen_profile(): void
    {
        $this->actor();

        $this->account();

        $data = CreateChatData::new(self::LABEL, 'gpt-6-luna', 'high');

        $profile = $this->dispatch(
            new CreateProfileCommand(
                CreateProfileData::new(
                    name: 'Reviewer',
                    driver: new CodexAccountProvider(),
                    model: 'gpt-6-luna',
                    brief: 'Review.',
                ),
            ),
        );

        $this->dispatch(new CreateChatCommand(self::ACCOUNT, $data, None::create(), new Some($profile->id)));

        $agent = $this->app->make(ActorResolver::class)->actorOf(Agent::query()->firstOrFail()->actor_id);

        $this->assertSame($profile->id, Profile::query()->forAgent($agent->actorId())->sole()->id);
    }

    public function test_a_profile_the_journal_uses_itself_is_refused_and_creates_nothing(): void
    {
        $this->actor();

        $this->account();

        $data = CreateChatData::new(self::LABEL, 'gpt-6-luna', 'high');

        $hidden = $this->hiddenProfile('editor');

        $command = new CreateChatCommand(self::ACCOUNT, $data, None::create(), new Some($hidden->id));

        $this->assertThrows(fn () => $this->dispatch($command), ProfileRefused::class);
        $this->assertCount(0, $this->domain(AgentsApi::class)->paginate(1, AgentFilters::all()));
    }

    public function test_a_chat_with_a_subject_is_linked_to_that_record(): void
    {
        $this->actor();

        $this->account();

        $data = CreateChatData::new(self::LABEL, 'gpt-6-luna', 'high');

        $task = $this->dispatch(
            new CreateTaskCommand(CreateTaskData::new(title: self::LABEL, brief: 'It refuses every password.')),
        );

        $subject = new RecordReference('task', $task->id);

        $created = $this->dispatch(
            new CreateChatCommand(self::ACCOUNT, $data, None::create(), None::create(), new Some($subject)),
        );

        $links = $this->app->make(LinkReader::class)->of($subject);

        $this->assertCount(1, $links->where('source_id', $created->inbox->id)->where('target_id', $task->id));
    }

    public function test_two_chats_share_the_hidden_profile_and_each_agent_reads_the_subject_and_the_first_message(): void
    {
        Queue::fake();

        $this->actor();

        $this->account();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: self::LABEL, brief: 'It drops.')));

        $this->dispatch($this->subjectChat($task->id));

        $created = $this->dispatch($this->subjectChat($task->id));

        $inboxes = $this->domain(InboxesApi::class);
        $message = $inboxes->findMessages(MessageFilters::inInbox($created->inbox->id)->last(1))->values()->sole();

        $read = $this->app->make(MessageTextWriter::class)
            ->textsOf($created->inbox->id, [$message->id], $this->actor())
            ->text;

        $agentActorIds = $this->domain(AgentsApi::class)->paginate(10, AgentFilters::all())->pluck('actorId')->all();

        $profileIds = array_unique(
            array_map(
                fn (string $actorId): string => Profile::query()->forAgent($actorId)->sole()->id,
                $agentActorIds,
            ),
        );

        $this->assertCount(2, $agentActorIds);
        $this->assertCount(1, $profileIds);
        $this->assertStringContainsString($task->id, $read);
        $this->assertStringContainsString($task->title, $read);
    }

    private function subjectChat(string $taskId): CreateChatCommand
    {
        return new CreateChatCommand(
            self::ACCOUNT,
            CreateChatData::new('Review', 'gpt-6-luna', 'low'),
            None::create(),
            None::create(),
            new Some(new RecordReference('task', $taskId)),
            new Some(self::reviewerProfile()),
            new Some(FirstMessageData::from(['body' => 'Hello'])),
        );
    }

    private static function reviewerProfile(): HiddenProfile
    {
        return new readonly class implements HiddenProfile
        {
            #[Override]
            public function key(): string
            {
                return 'chat.test-profile';
            }

            #[Override]
            public function name(): string
            {
                return 'Reviewer';
            }

            #[Override]
            public function brief(): string
            {
                return 'Review.';
            }

            #[Override]
            public function tools(): array
            {
                return [];
            }

            #[Override]
            public function journalTools(): array
            {
                return [];
            }
        };
    }

    private function account(): void
    {
        config(['journal.accounts.root' => storage_path('framework/testing/accounts-'.uniqid())]);

        $data = CreateAccountData::new(new CodexAccountProvider(), 'an-api-key', 'Work');

        $this->dispatch(new CreateAccountCommand(self::ACCOUNT, $data));
    }
}
