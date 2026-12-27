<?php

declare(strict_types=1);

namespace Tests\Engine\Actors;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use App\Http\Actions\ReaderActionAddress;
use App\Mcp\JournalServer;
use App\Mcp\Tools\ReadProcessTool;
use App\Mcp\Tools\SearchTool;
use App\Mcp\Tools\StopProcessTool;
use App\Mcp\Tools\UpdateProcessTool;
use App\Models\User;
use Domain\Core\Agents\Mcp\Tools\UpdateAgentTool;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Mcp\Tools\AddInboxMemberTool;
use Domain\Core\Inboxes\Mcp\Tools\CreateInboxTool;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Domain\Core\Inboxes\Mcp\Tools\DeleteMessageTool;
use Domain\Core\Inboxes\Mcp\Tools\IndexMessagesTool;
use Domain\Core\Inboxes\Mcp\Tools\ReadMessageTool;
use Domain\Core\Inboxes\Mcp\Tools\ReadUploadTool;
use Domain\Core\Inboxes\Mcp\Tools\UpdateMessageTool;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\JournalLinks\Commands\WithdrawJournalInvite\WithdrawJournalInviteCommand;
use Domain\JournalLinks\Enums\InviteRefusal;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Mcp\Tools\DeleteMemoryTool;
use Domain\Memory\Mcp\Tools\UpdateMemoryTool;
use Domain\Profiles\Mcp\Tools\AddProfileAgentTool;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Mcp\Tools\RestoreProjectBackupTool;
use Domain\Projects\Tests\Support\SeedsStorage;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Mcp\Tools\AnswerQuestionTool;
use Domain\Questions\Mcp\Tools\DeleteQuestionTool;
use Domain\Questions\Mcp\Tools\IndexQuestionsTool;
use Domain\Scripts\Commands\SetScriptStoreValue\SetScriptStoreValueCommand;
use Domain\Scripts\Data\SetScriptStoreValueData;
use Domain\Scripts\Data\StoreValueData;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Mcp\Tools\AssignManyTasksTool;
use Domain\Tasks\Mcp\Tools\AssignTaskTool;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

/**
 * What belongs to one user and the agents of that user is not found by a second user, on a page, through an address
 * that changes it, or by a tool of an agent.
 */
#[TestSubject(ActorUserReader::class)]
final class ActorUserReaderTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsJournalLinks;
    use SeedsProfiles;
    use SeedsStorage;
    use StartsBackgroundProcesses;

    private const string WORDS = 'Lighthouse';

    private Actor $first;

    private AgentResource $agent;

    private InboxResource $inbox;

    protected function setUp(): void
    {
        parent::setUp();

        $this->first = $this->actor();
        $this->agent = $this->agentOn($this->codexAccount('Agent'));
        $this->inbox = $this->inboxWith($this->first, $this->agent);
    }

    public function test_the_store_of_an_agent_is_cleared_by_its_user_and_an_owner_alone(): void
    {
        $address = route('agents.store.clear', $this->agent->id);

        $this->keepValue();

        $this->assertRefused(fn () => $this->post($address));
        $this->assertDatabaseCount('script_store_values', 1);

        $this->enter($this->first);
        $this->post($address)->assertRedirect();
        $this->assertDatabaseCount('script_store_values', 0);

        $this->keepValue();
        $this->actingOwner();
        $this->post($address)->assertRedirect();
        $this->assertDatabaseCount('script_store_values', 0);
    }

    public function test_a_memory_is_not_read_changed_or_deleted(): void
    {
        $command = new CreateMemoryCommand(CreateMemoryData::new(text: self::WORDS, weight: 9));
        $memory = $this->asActor($this->agent, fn () => $this->dispatch($command));

        $this->get(route('memories.show', $memory->id))->assertOk();

        $this->assertRefused(fn () => $this->get(route('memories.show', $memory->id)));
        $this->assertRefused(fn () => $this->post("/actions/UpdateMemoryCommand/{$memory->id}", ['text' => 'Taken']));
        $this->assertRefused(fn () => $this->post("/actions/DeleteMemoryCommand/{$memory->id}"));
        $this->assertNothingListed('memories.index');

        $this->assertToolRefused(UpdateMemoryTool::class, [
            'memory' => $memory->id,
            'text' => 'Taken',
        ]);

        $this->assertToolRefused(DeleteMemoryTool::class, ['memory' => $memory->id]);

        $this->assertDatabaseHas('memories', [
            'id' => $memory->id,
            'text' => self::WORDS,
        ]);
    }

    public function test_a_question_is_not_read_answered_or_deleted(): void
    {
        $command = new CreateQuestionCommand(CreateQuestionData::new(title: self::WORDS, context: 'Which one?'));
        $question = $this->asActor($this->agent, fn () => $this->dispatch($command));

        $this->get(route('questions.show', $question->id))->assertOk();

        $this->assertRefused(fn () => $this->get(route('questions.show', $question->id)));

        $this->assertRefused(fn () => $this->post("/actions/AnswerQuestionCommand/{$question->id}", [
            'answer' => 'Me',
        ]));

        $this->assertRefused(fn () => $this->post("/actions/DeleteQuestionCommand/{$question->id}"));
        $this->assertNothingListed('questions.index');

        $this->assertToolRefused(AnswerQuestionTool::class, [
            'question' => $question->id,
            'answer' => 'Me',
        ]);

        $this->assertToolRefused(DeleteQuestionTool::class, ['question' => $question->id]);

        JournalServer::tool(IndexQuestionsTool::class)->assertHasNoErrors()->assertDontSee(self::WORDS);

        $this->assertDatabaseHas('questions', [
            'id' => $question->id,
            'answer' => null,
        ]);
    }

    public function test_a_chat_is_not_read_or_changed(): void
    {
        $message = $this->dispatch(new CreateMessageCommand($this->inbox->id, CreateMessageData::new(self::WORDS)));

        $named = [
            'inbox' => $this->inbox->id,
            'message' => $message->id,
        ];

        $this->get(route('inboxes.show', $this->inbox->id))->assertOk();

        $this->assertRefused(fn () => $this->get(route('inboxes.show', $this->inbox->id)));

        JournalServer::tool(IndexMessagesTool::class, ['inbox' => $this->inbox->id])->assertHasErrors();

        $this->assertToolRefused(ReadMessageTool::class, $named);

        $this->assertToolRefused(UpdateMessageTool::class, [
            ...$named,
            'body' => 'Taken',
        ]);

        $this->assertToolRefused(DeleteMessageTool::class, $named);

        $this->assertToolRefused(ReadUploadTool::class, [
            'inbox' => $this->inbox->id,
            'upload' => $message->id,
        ]);

        JournalServer::tool(SearchTool::class, ['words' => self::WORDS])->assertDontSee($this->inbox->id);
    }

    public function test_an_agent_reads_the_chat_of_its_user_with_another_agent_and_changes_no_words_in_it(): void
    {
        $message = $this->dispatch(new CreateMessageCommand($this->inbox->id, CreateMessageData::new(self::WORDS)));

        $named = [
            'inbox' => $this->inbox->id,
            'message' => $message->id,
        ];

        $this->enter($this->agentOn($this->codexAccount('Another')));

        JournalServer::tool(ReadMessageTool::class, $named)->assertHasNoErrors()->assertSee(self::WORDS);
        JournalServer::tool(SearchTool::class, ['words' => self::WORDS])->assertSee($this->inbox->id);

        $this->assertToolRefused(UpdateMessageTool::class, [
            ...$named,
            'body' => 'Taken',
        ]);
    }

    public function test_a_process_is_not_read_changed_or_stopped(): void
    {
        $processId = $this->backgroundProcessOf($this->agent, $this->inbox->id, 'tests', 'make test');

        $this->get(route('settings.processes.show', $processId))->assertOk();

        JournalServer::tool(ReadProcessTool::class, ['process' => $processId])->assertHasNoErrors();

        $this->actor();

        JournalServer::tool(ReadProcessTool::class, ['process' => $processId])->assertHasErrors();

        $this->assertToolRefused(UpdateProcessTool::class, [
            'process' => $processId,
            'type' => 'server',
        ]);

        $this->assertToolRefused(StopProcessTool::class, ['process' => $processId]);

        $this->assertDatabaseHas('processes', [
            'id' => $processId,
            'stop_reason' => null,
        ]);
    }

    public function test_an_agent_and_a_project_are_not_worked_with(): void
    {
        $data = CreateProjectData::new(name: 'Lighthouse', folder: '/Users/someone/projects/lighthouse');
        $project = $this->dispatch(new CreateProjectCommand($data));

        $this->assertRefused(fn () => $this->post(route('projects.link', $project->id)));

        $this->assertRefused(fn () => $this->post(route('projects.agents.store', $this->agent->id), [
            'project' => $project->id,
            'folder' => 'copy',
        ]));

        $this->assertToolRefused(RestoreProjectBackupTool::class, [
            'project' => $project->id,
            'backup' => $project->id,
        ]);
    }

    public function test_the_folder_an_agent_works_in_is_left_by_its_user_alone(): void
    {
        $project = $this->readyProject();
        $command = new CreateProjectCheckoutCommand($project->id, new CreateProjectCheckoutData(FolderMode::ProjectFolder));
        $checkoutId = $this->asActor($this->agent, fn (): string => $this->dispatch($command)->id);

        foreach (['ChooseProjectCheckoutCommand', 'EndProjectCheckoutCommand'] as $name) {
            $address = "/actions/{$name}/{$project->id}";

            $this->assertRefused(fn () => $this->post($address, ['checkout' => $checkoutId]));
        }

        $this->enter($this->first);

        $this->post("/actions/EndProjectCheckoutCommand/{$project->id}", ['checkout' => $checkoutId])->assertRedirect();
    }

    public function test_what_an_agent_makes_is_decided_by_its_user(): void
    {
        $profile = $this->asActor($this->agent, fn () => $this->profile());
        $invite = $this->invite($this->app->make(ActorResolver::class)->actorOf($this->agent->actorId));
        $managed = Profile::query()->findOrFail($profile->id);

        $this->assertFalse($managed->isManagedBy($this->newActor()));
        $this->assertTrue($managed->isManagedBy($this->first));

        $address = ReaderActionAddress::of(WithdrawJournalInviteCommand::class, $invite->id);

        $this->assertRefused(fn () => $this->post($address));

        $this->enter($this->first);
        $this->post($address)->assertRedirect();
        $this->assertEquals(new Some(InviteRefusal::Withdrawn), $invite->refresh()->refusal());
    }

    public function test_an_agent_is_put_to_work_by_its_user_and_an_owner_alone(): void
    {
        $agentId = $this->agent->actorId;

        $this->actor();

        $profile = $this->profile();
        $inbox = $this->inboxWith($this->current()->actor());
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(self::WORDS)));

        $calls = [
            AddProfileAgentTool::class => [
                'profile' => $profile->id,
                'actor' => $agentId,
            ],
            AddInboxMemberTool::class => [
                'inbox' => $inbox->id,
                'member' => $agentId,
            ],
            CreateInboxTool::class => [
                'label' => 'Talk',
                'members' => [$agentId],
            ],
            CreateMessageTool::class => [
                'to' => $agentId,
                'body' => 'Work for me',
            ],
            AssignTaskTool::class => [
                'task' => $task->id,
                'holder' => $agentId,
            ],
            AssignManyTasksTool::class => [
                'tasks' => [$task->id],
                'holder' => $agentId,
            ],
        ];

        foreach ($calls as $tool => $arguments) {
            JournalServer::tool($tool, $arguments)->assertHasErrors();
        }

        $this->withExceptionHandling()
            ->post("/actions/AddInboxMemberCommand/{$inbox->id}", ['member' => $agentId])
            ->assertSessionHasErrors('form');

        $this->assertDatabaseMissing('agent_profiles', ['actor_id' => $agentId]);

        $this->assertDatabaseMissing('inbox_members', [
            'inbox_id' => $inbox->id,
            'actor_id' => $agentId,
        ]);

        $this->assertDatabaseMissing('tasks', ['holder_actor_id' => $agentId]);

        Queue::fake();

        $this->actingOwner();

        unset($calls[AddInboxMemberTool::class]);

        foreach ($calls as $tool => $arguments) {
            JournalServer::tool($tool, $arguments)->assertHasNoErrors();
        }
    }

    #[WritesRecords('an agent of an older version, from before each had a user')]
    public function test_an_agent_without_a_user_is_changed_by_an_owner_of_the_journal_alone(): void
    {
        $agent = $this->agent;

        $values = [
            'agent' => $agent->id,
            'name' => 'Grace',
        ];

        Agent::query()->whereKey($agent->id)->update(['owner_actor_id' => null]);

        $offline = ['actor' => $agent->actorId];

        $addresses = [
            route('agents.store.clear', $agent->id),
            ReaderActionAddress::withoutRecord(MarkActorOfflineCommand::class, $offline),
        ];

        $this->keepValue();

        foreach ($addresses as $address) {
            $this->assertRefused(fn () => $this->post($address));
        }

        JournalServer::tool(UpdateAgentTool::class, $values)->assertHasErrors();

        $this->actingOwner();

        foreach ($addresses as $address) {
            $this->post($address)->assertRedirect();
        }

        JournalServer::tool(UpdateAgentTool::class, $values)->assertHasNoErrors();

        $this->assertDatabaseHas('agents', [
            'id' => $agent->id,
            'name' => 'Grace',
        ]);
    }

    public function test_files_are_not_published_for_an_agent_of_someone_else(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->post(route('publications.store'), ['actors' => [$this->agent->actorId]])->assertForbidden();
    }

    public function test_the_logs_of_the_journal_and_its_users_are_for_owners(): void
    {
        foreach (['settings.request-log', 'settings.system-log', 'settings.services'] as $page) {
            $this->assertRefused(fn () => $this->get(route($page)));
        }

        $this->assertRefused(fn () => $this->post(route('users.store')));
        $this->assertRefused(fn () => $this->post(route('users.delete', $this->first->actorId())));

        $this->get(route('settings'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('sectionGroups.2.links', 1)
            ->where('sectionGroups.2.links.0.href', route('settings.processes'))
            ->etc());
    }

    /**
     * Has a script keep a value for the agent.
     */
    private function keepValue(): void
    {
        $data = SetScriptStoreValueData::new('count', StoreValueData::from(['value' => 1]));

        $this->dispatch(
            new SetScriptStoreValueCommand(None::create(), new Some($this->agent->actorId), None::create(), $data),
        );
    }

    /**
     * Acts as the actor from now on.
     */
    private function enter(Actor $actor): void
    {
        foreach (User::query()->whereKey($actor->actorId())->get() as $user) {
            $this->actingAs($user);
        }

        $this->current()->actAs($actor);
    }

    /**
     * Asserts that a second user finds nothing.
     */
    private function assertRefused(callable $request): void
    {
        $this->actor();

        $this->withExceptionHandling();

        $request()->assertNotFound();

        $this->withoutExceptionHandling();
    }

    /**
     * Asserts that the list of a second user is empty.
     */
    private function assertNothingListed(string $routeName): void
    {
        $this->actor();

        $this->get(route($routeName))->assertInertia(
            static fn (AssertableInertia $page) => $page->has('results.items', 0)->etc(),
        );
    }

    /**
     * Asserts that the actor who acts now may not use the tool on the record.
     *
     * @param  class-string  $tool
     * @param  array<string, string>  $arguments
     */
    private function assertToolRefused(string $tool, array $arguments): void
    {
        JournalServer::tool($tool, $arguments)->assertHasErrors([__('core.policy.unavailable')]);
    }
}
