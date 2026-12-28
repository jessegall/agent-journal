<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Codex\Effort;
use App\Drivers\Codex\Model;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Domains\Paginated;
use App\Engine\Options\Some;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Events\ChatStartedInProject;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateChatCommand::class)]
final class CreateChatTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string LABEL = 'Fix the login';

    public function test_a_chat_is_an_agent_on_the_chosen_account_and_an_inbox_between_the_actor_and_it(): void
    {
        $viewer = $this->actor();

        $accountId = $this->codexAccount('Work');

        $data = CreateChatData::new(self::LABEL, 'gpt-6-luna', 'high');

        $created = $this->dispatch(new CreateChatCommand($accountId, $data));

        $chat = $this->domain(InboxesApi::class)->findOrFailById($created->inbox->id);
        $agent = Agent::query()->firstOrFail();

        $this->assertSame(self::LABEL, $chat->label);

        $expected = [$viewer->actorId(), $agent->actor_id];

        $actual = $this->domain(InboxesApi::class)
            ->findMany(InboxFilters::all()->withMembers()->only($chat->id))
            ->sole()
            ->memberActorIds();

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

        $accountId = $this->codexAccount('Work');

        $data = CreateChatData::new(
            self::LABEL,
            'gpt-6-luna',
            'high',
            'separate-copy',
            isRepositoryOpened: false,
        );

        $this->dispatch(new CreateChatCommand($accountId, $data, new Some('01JPROJECT')));

        $agentActorId = Agent::query()->firstOrFail()->actor_id;

        $this->assertRaised(ChatStartedInProject::class, fn (
            ChatStartedInProject $event,
        ): bool => $event->agentActorId === $agentActorId
            && $event->project === '01JPROJECT'
            && $event->folder->select('separate-copy')->isDefined()
            && ! $event->isRepositoryOpened);
    }

    public function test_a_chat_without_a_project_starts_its_agent_nowhere(): void
    {
        $this->actor();

        $this->recordEvents();

        $accountId = $this->codexAccount('Work');

        $data = CreateChatData::new(self::LABEL, 'gpt-6-luna', 'high');

        $this->dispatch(new CreateChatCommand($accountId, $data));

        $this->assertNotRaised(ChatStartedInProject::class);
    }

    public function test_a_chat_that_starts_empty_opens_no_run_and_writes_no_message(): void
    {
        $data = CreateChatData::new(self::LABEL, 'gpt-6-luna', 'high');

        $this->dispatch(new CreateChatCommand($this->codexAccount('Work'), $data));

        $this->assertDatabaseCount('agents', 1);
        $this->assertDatabaseCount('driver_runs', 0);
        $this->assertDatabaseCount('messages', 0);
        $this->assertDatabaseCount('agent_assignments', 0);
    }

    public function test_a_machine_is_refused_where_no_part_of_the_journal_has_machines(): void
    {
        $data = CreateChatData::new(self::LABEL, 'gpt-6-luna', 'high');
        $projectId = (string) Str::ulid();

        $command = new CreateChatCommand(
            $this->codexAccount('Work'),
            $data,
            new Some($projectId),
            machine: new Some('Atlas'),
        );

        $this->assertThrows(
            fn () => $this->dispatch($command),
            static fn (DomainRefusal $refused): bool => $refused->field()->isSameAs(new Some('machine')),
        );

        $this->assertDatabaseCount('agents', 0);
        $this->assertDatabaseCount('inboxes', 0);
    }

    public function test_a_chat_on_an_unknown_account_is_refused_and_creates_nothing(): void
    {
        $data = CreateChatData::new(self::LABEL, 'gpt-6-luna', 'high');

        $actor = $this->actor();

        $this->assertThrows(
            fn () => $this->dispatch(new CreateChatCommand((string) Str::ulid(), $data)),
            ModelNotFoundException::class,
        );

        $this->assertCount(0, $this->domain(AgentsApi::class)->findMany(AgentFilters::all(), new Paginated(1)));
        $this->assertCount(0, $this->domain(InboxesApi::class)->findMany(InboxFilters::forActor($actor)));
    }
}
