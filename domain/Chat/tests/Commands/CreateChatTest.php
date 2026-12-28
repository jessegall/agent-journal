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
use Domain\Chat\Data\FirstMessageData;
use Domain\Chat\Events\ChatStartedInProject;
use Domain\Chat\Exceptions\ChatStartRefused;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateChatCommand::class)]
final class CreateChatTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string LABEL = 'Fix the login';

    /**
     * The account of the requests under a key.
     */
    private string|null $accountId = null;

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

    public function test_the_same_request_under_one_key_starts_one_chat(): void
    {
        $this->actor();

        $command = $this->keyed(self::LABEL);
        $first = $this->dispatch($command);
        $again = $this->dispatch($command);

        $this->assertSame([$first->agentActorId, $first->inbox->id], [$again->agentActorId, $again->inbox->id]);
        $this->assertDatabaseCount('agents', 1);
        $this->assertDatabaseCount('messages', 1);
        $this->assertDatabaseCount('chat_start_receipts', 1);
    }

    #[WritesRecords('A chat that is stored between the look and the write of the same request.')]
    public function test_the_same_request_sent_twice_at_once_starts_one_chat(): void
    {
        $this->actor();

        $command = $this->keyed(self::LABEL);
        $first = $this->dispatch($command);
        $digest = DB::table('chat_start_receipts')->value('key_digest');

        // The second one looks before the receipt of the first is there, and writes its own after it.
        DB::table('chat_start_receipts')->update(['key_digest' => 'not there yet']);

        DB::listen(static function (QueryExecuted $query) use ($digest): void {
            if (str_starts_with($query->sql, 'insert into "messages"')) {
                DB::table('chat_start_receipts')->update(['key_digest' => $digest]);
            }
        });

        // The bus does a command again that the unique index refused.
        $this->assertThrows(fn () => $this->dispatch($command), UniqueConstraintViolationException::class);

        DB::table('chat_start_receipts')->update(['key_digest' => $digest]);

        $this->assertSame($first->inbox->id, $this->dispatch($command)->inbox->id);
        $this->assertDatabaseCount('agents', 1);
    }

    public function test_a_key_that_started_another_chat_and_one_whose_chat_is_gone_are_refused(): void
    {
        $this->actor();

        $first = $this->dispatch($this->keyed(self::LABEL));

        $this->assertStartRefused('chat_start.key_reused', $this->keyed('Another chat'));

        $this->dispatch(new DeleteInboxCommand($first->inbox->id));

        $this->assertStartRefused('chat_start.chat_gone', $this->keyed(self::LABEL));
        $this->assertDatabaseCount('chat_start_receipts', 1);
    }

    public function test_the_key_of_one_user_starts_a_chat_of_another(): void
    {
        $this->actor();
        $this->dispatch($this->keyed(self::LABEL));

        $this->actor();
        $this->dispatch($this->keyed(self::LABEL));

        $this->assertDatabaseCount('chat_start_receipts', 2);
    }

    /**
     * A request for a chat with this name, always under the same key.
     */
    private function keyed(string $label): CreateChatCommand
    {
        $this->accountId ??= $this->codexAccount('Work');

        return new CreateChatCommand(
            $this->accountId,
            CreateChatData::new($label, 'gpt-6-luna', 'high'),
            message: new Some(FirstMessageData::new('The export crashes.')),
            requestKey: new Some('a-key-of-the-form'),
        );
    }

    /**
     * Asserts that the request is refused for this reason and starts no agent.
     */
    private function assertStartRefused(string $refusal, CreateChatCommand $command): void
    {
        $agents = Agent::query()->count();

        $this->assertThrows(
            fn () => $this->dispatch($command),
            static fn (ChatStartRefused $refused): bool => $refused->refusal === $refusal,
        );

        $this->assertSame($agents, Agent::query()->count());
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
