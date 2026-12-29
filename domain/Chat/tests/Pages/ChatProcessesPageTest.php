<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\ProcessQueue;
use Domain\Chat\Http\Pages\ChatProcessesPage;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsRowsRead;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatProcessesPage::class)]
final class ChatProcessesPageTest extends EngineTestCase
{
    use CountsRowsRead;
    use SeedsAccounts;
    use SeedsInbox;
    use StartsBackgroundProcesses;

    private Actor $user;

    private AgentResource $agent;

    private string $chatId;

    /**
     * A child agent the agent started in the chat, with the id of the inbox it shares with the agent.
     *
     * @var array{AgentResource, string}
     */
    private array $child;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->actor();
        $this->agent = $this->agentOn($this->codexAccount('Agents'));
        $this->chatId = $this->chatOf($this->user, $this->agent);
        $this->child = $this->childIn($this->chatId, $this->agent);
    }

    public function test_the_list_holds_the_processes_of_the_agent_and_its_children(): void
    {
        [$child, $sharedId] = $this->child;

        $first = $this->backgroundProcessOf($this->agent, $this->chatId, 'own', 'make');
        $second = $this->backgroundProcessOf($child, $sharedId, 'of the subagent', 'make');

        $this->get(route('chats.processes', $this->chatId))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('processes.items', 2)
            ->where('processes.items.0.id', $first)
            ->where('processes.items.1.id', $second)
            ->etc());
    }

    #[WritesRecords('more ended processes than the test has time to run')]
    public function test_the_list_reads_no_more_ended_processes_however_many_the_chat_has(): void
    {
        [$child, $sharedId] = $this->child;
        // A table of a hundred rows is read whole, as that is cheaper than an index for it.
        DB::statement('set local enable_seqscan = off');

        $own = $this->backgroundProcessOf($this->agent, $this->chatId, 'own', 'make');
        $ofChild = $this->backgroundProcessOf($child, $sharedId, 'of the subagent', 'make');
        $this->addCopies($own, 0, 50);
        $this->addCopies($ofChild, 1000, 50);
        $readOfFew = $this->rowsReadForTheEndedProcesses();

        $this->addCopies($own, 2000, 5000);
        $this->addCopies($ofChild, 8000, 5000);
        $readOfMany = $this->rowsReadForTheEndedProcesses();

        // One page and one more, of the chat and of the child, each found in an index and then fetched by its id.
        $this->assertLessThanOrEqual(4 * 21, $readOfFew);
        $this->assertLessThanOrEqual(4 * 21, $readOfMany);
    }

    public function test_a_process_of_another_chat_is_left_out_but_counts_in_the_line(): void
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        $secondChatId = $this->chatOf($this->user, $this->agent);
        $this->backgroundProcessOf($this->agent, $secondChatId, 'running elsewhere', 'make');
        $this->backgroundProcessOf($this->agent, $secondChatId, 'waiting elsewhere', 'make');
        $first = $this->backgroundProcessOf($this->agent, $this->chatId, 'own', 'make');

        $this->get(route('chats.processes', $this->chatId))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('processes.items', 1)
            ->where('processes.items.0.id', $first)
            ->where(
                'processes.items.0.state.words',
                __('core.engine.shell.process_observation.queued', ['place' => '2nd']),
            )
            ->etc());
    }

    public function test_who_takes_no_part_in_the_chat_does_not_see_its_processes(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->assertNotSame(200, $this->get(route('chats.processes', $this->chatId))->status());
    }

    /**
     * Adds ended copies of the process, numbered from the first number on.
     */
    private function addCopies(string $processId, int $first, int $count): void
    {
        DB::statement(<<<'SQL'
            insert into processes
            select copy.* from processes, generate_series(?::int, ?::int) as n,
                jsonb_populate_record(processes, jsonb_build_object(
                    'id', lpad(n::text, 26, '0'),
                    'status', 'finished',
                    'tool_call_id', 'copy-' || n,
                    'number', 100 + n,
                    'updated_at', now() - n * interval '1 second'
                )) as copy
            where processes.id = ?
            SQL, [$first + 1, $first + $count, $processId]);

        DB::statement('analyze processes');
    }

    /**
     * Opens the list and counts the rows of processes its query for the ended ones read.
     */
    private function rowsReadForTheEndedProcesses(): int
    {
        $asked = [];

        DB::listen(static function (QueryExecuted $query) use (&$asked): void {
            if (str_contains($query->sql, 'json_array_elements_text')) {
                $asked = [$query->sql, $query->bindings];
            }
        });

        $this->get(route('chats.processes', $this->chatId))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('processes.items', 22)
            ->etc());

        [$sql, $bindings] = $asked;

        return $this->rowsReadBy($sql, $bindings);
    }

    /**
     * A chat of the user and the agent, by its id.
     */
    private function chatOf(Actor $user, AgentResource $agent): string
    {
        return $this->openInbox('Talk', [$user, $agent])->id;
    }

    /**
     * A child agent the agent started in the chat, with the id of the inbox it shares with the agent.
     *
     * @return array{AgentResource, string}
     */
    private function childIn(string $chatId, AgentResource $agent): array
    {
        $child = $this->agentOn($this->codexAccount('Subagents'));
        $shared = $this->openInbox('Routes', [$agent, $child]);

        $data = AssignmentReceiptData::new(
            InboxSubject::of($chatId),
            hash('sha256', 'request'),
            hash('sha256', 'Read the routes.'),
        );

        $command = new AssignAgentCommand($agent->id, $child->id, $shared->id, 'Read the routes.', $data);

        $this->asActor($agent, fn () => $this->dispatch($command));

        return [$child, $shared->id];
    }
}
