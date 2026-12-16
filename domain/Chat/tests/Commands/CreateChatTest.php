<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Codex\Effort;
use App\Drivers\Codex\Model;
use App\Engine\Drivers\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Records\LinkReader;
use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Data\FirstMessageData;
use Domain\Chat\Data\HiddenProfileData;
use Domain\Chat\Events\ChatStartedInProject;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\ProfilesApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\TasksApi;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Queue;
use PhpOption\None;
use PhpOption\Some;

#[CommandTest(CreateChatCommand::class)]
final class CreateChatTest extends EngineTestCase
{
    private const string ACCOUNT = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    private const string LABEL = 'Fix the login';

    public function test_a_chat_is_an_agent_on_the_chosen_account_and_an_inbox_between_the_actor_and_it(): void
    {
        $viewer = $this->actor();

        $this->account();

        $data = CreateChatData::from(['label' => self::LABEL, 'model' => 'gpt-6-luna', 'effort' => 'high']);

        $created = $this->dispatch(new CreateChatCommand(self::ACCOUNT, $data, None::create(), None::create(), None::create(), None::create(), None::create()));

        $chat = $this->domain(InboxesApi::class)->findOrFail($created->id);
        $agent = Agent::query()->firstOrFail();

        $this->assertSame(self::LABEL, $chat->label);
        $this->assertEqualsCanonicalizing([$viewer->getKey(), $agent->actor_id], $chat->memberActorIds());

        $this->assertSame([
            new CodexAccountProvider()->agentDriver(),
            Model::Luna,
            Effort::High,
        ], [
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

        $data = CreateChatData::from([
            'label' => self::LABEL,
            'model' => 'gpt-6-luna',
            'effort' => 'high',
            'folderMode' => FolderMode::SeparateCopy,
        ]);

        $this->dispatch(new CreateChatCommand(self::ACCOUNT, $data, new Some('01JPROJECT'), None::create(), None::create(), None::create(), None::create()));

        $agentActorId = Agent::query()->firstOrFail()->actor_id;

        $this->assertRaised(ChatStartedInProject::class, fn (ChatStartedInProject $event): bool => $event->agentActorId === $agentActorId
            && $event->projectId === '01JPROJECT'
            && $event->folderMode->is(FolderMode::SeparateCopy));
    }

    public function test_a_chat_without_a_project_starts_its_agent_nowhere(): void
    {
        $this->actor();
        $this->recordEvents();

        $this->account();

        $data = CreateChatData::from(['label' => self::LABEL, 'model' => 'gpt-6-luna', 'effort' => 'high']);

        $this->dispatch(new CreateChatCommand(self::ACCOUNT, $data, None::create(), None::create(), None::create(), None::create(), None::create()));

        $this->assertNotRaised(ChatStartedInProject::class);
    }

    public function test_a_chat_on_an_unknown_account_is_refused_and_creates_nothing(): void
    {
        $data = CreateChatData::from(['label' => self::LABEL, 'model' => 'gpt-6-luna', 'effort' => 'high']);

        $actor = $this->actor();

        $this->assertThrows(fn () => $this->dispatch(new CreateChatCommand(self::ACCOUNT, $data, None::create(), None::create(), None::create(), None::create(), None::create())), ModelNotFoundException::class);

        $this->assertSame([], $this->domain(AgentsApi::class)->actorIds());
        $this->assertCount(0, $this->domain(InboxesApi::class)->forActor($actor));
    }

    public function test_the_agent_works_by_the_chosen_profile(): void
    {
        $this->actor();

        $this->account();

        $data = CreateChatData::from(['label' => self::LABEL, 'model' => 'gpt-6-luna', 'effort' => 'high']);

        $profileData = CreateProfileData::from([
            'name' => 'Reviewer',
            'program' => 'codex',
            'model' => 'gpt-6-luna',
            'brief' => 'Review.',
        ]);

        $profile = $this->domain(ProfilesApi::class)->create($profileData);

        $this->dispatch(new CreateChatCommand(self::ACCOUNT, $data, None::create(), new Some($profile->id), None::create(), None::create(), None::create()));

        $agent = $this->domain(ActorsApi::class)->findOrFail(Agent::query()->firstOrFail()->actor_id);

        $this->assertSame($profile->id, $this->domain(ProfilesApi::class)->ofAgent($agent->getKey())->get()->id);
    }

    public function test_a_profile_the_journal_uses_itself_is_refused_and_creates_nothing(): void
    {
        $this->actor();

        $this->account();

        $data = CreateChatData::from(['label' => self::LABEL, 'model' => 'gpt-6-luna', 'effort' => 'high']);

        $profileData = CreateProfileData::from([
            'name' => 'Editor',
            'program' => 'codex',
            'model' => 'gpt-6-luna',
            'brief' => 'Edit the script.',
        ]);

        $hidden = $this->domain(ProfilesApi::class)->createHidden('editor', $profileData);
        $command = new CreateChatCommand(self::ACCOUNT, $data, None::create(), new Some($hidden->id), None::create(), None::create(), None::create());

        $this->assertThrows(fn () => $this->dispatch($command), ProfileRefused::class);
        $this->assertSame([], $this->domain(AgentsApi::class)->actorIds());
    }

    public function test_a_chat_with_a_subject_is_linked_to_that_record(): void
    {
        $this->actor();

        $this->account();

        $data = CreateChatData::from(['label' => self::LABEL, 'model' => 'gpt-6-luna', 'effort' => 'high']);

        $task = $this->domain(TasksApi::class)->create(CreateTaskData::from([
            'title' => self::LABEL,
            'brief' => 'It refuses every password.',
        ]));

        $subject = new RecordReference('task', $task->id);

        $created = $this->dispatch(new CreateChatCommand(self::ACCOUNT, $data, None::create(), None::create(), new Some($subject), None::create(), None::create()));

        $links = $this->app->make(LinkReader::class)->of($subject);

        $this->assertCount(1, $links->where('source_id', $created->id)->where('target_id', $task->id));
    }

    public function test_two_chats_share_the_hidden_profile_and_each_agent_reads_the_subject_and_the_first_message(): void
    {
        Queue::fake();

        $this->actor();

        $this->account();

        $task = $this->domain(TasksApi::class)->create(CreateTaskData::from([
            'title' => self::LABEL,
            'brief' => 'It drops.',
        ]));

        $this->dispatch($this->subjectChat($task->id));

        $created = $this->dispatch($this->subjectChat($task->id));

        $message = $this->domain(InboxesApi::class)->findOrFail($created->id)->messages()->sole();
        $read = $this->app->make(MessageTextWriter::class)->textOf($message, $this->actor());

        $agentActorIds = $this->domain(AgentsApi::class)->actorIds();
        $profileIds = array_unique(array_map(fn (string $actorId): string => $this->domain(ProfilesApi::class)->ofAgent($actorId)->get()->id, $agentActorIds));

        $this->assertCount(2, $agentActorIds);
        $this->assertCount(1, $profileIds);
        $this->assertStringContainsString($task->id, $read);
        $this->assertStringContainsString($task->title, $read);
    }

    private function subjectChat(string $taskId): CreateChatCommand
    {
        $data = CreateChatData::from(['label' => 'Review', 'model' => 'gpt-6-luna', 'effort' => 'low']);

        $hidden = HiddenProfileData::from([
            'key' => 'chat.test-profile',
            'profile' => CreateProfileData::from([
                'name' => 'Helper',
                'program' => 'codex',
                'model' => 'gpt-6-luna',
                'brief' => 'Help.',
            ]),
        ]);

        return new CreateChatCommand(
            self::ACCOUNT,
            $data,
            None::create(),
            None::create(),
            new Some(new RecordReference('task', $taskId)),
            new Some($hidden),
            new Some(FirstMessageData::from(['body' => 'Hello'])),
        );
    }

    private function account(): void
    {
        config(['journal.accounts.root' => storage_path('framework/testing/accounts-'.uniqid())]);

        $data = CreateAccountData::from([
            'provider' => new CodexAccountProvider(),
            'label' => 'Work',
            'secret' => 'an-api-key',
        ]);

        $this->dispatch(new CreateAccountCommand(self::ACCOUNT, $data));
    }
}
