<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\ProcessQueue;
use Domain\Chat\Http\Pages\ChatProcessesPage;
use Domain\Core\Agents\Commands\AssignSubagent\AssignSubagentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ChatProcessesPage::class)]
final class ChatProcessesPageTest extends EngineTestCase
{
    use SeedsAccounts;
    use StartsBackgroundProcesses;

    private Actor $user;

    private AgentResource $agent;

    private string $chatId;

    /**
     * A subagent the agent started in the chat, with the id of the inbox it shares with the agent.
     *
     * @var array{AgentResource, string}
     */
    private array $subagent;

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
        $this->subagent = $this->subagentIn($this->chatId, $this->agent);
    }

    public function test_the_list_holds_the_processes_of_the_agent_and_its_subagents(): void
    {
        [$child, $sharedId] = $this->subagent;

        $first = $this->backgroundProcessOf($this->agent, $this->chatId, 'own', 'make');
        $second = $this->backgroundProcessOf($child, $sharedId, 'of the subagent', 'make');

        $this->get(route('chats.processes', $this->chatId))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('processes.items', 2)
            ->where('processes.items.0.id', $first)
            ->where('processes.items.1.id', $second)
            ->etc());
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
     * A chat of the user and the agent, by its id.
     */
    private function chatOf(Actor $user, AgentResource $agent): string
    {
        return $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user, $agent])->id;
    }

    /**
     * A subagent the agent started in the chat, with the id of the inbox it shares with the agent.
     *
     * @return array{AgentResource, string}
     */
    private function subagentIn(string $chatId, AgentResource $agent): array
    {
        $child = $this->agentOn($this->codexAccount('Subagents'));
        $shared = $this->domain(InboxesApi::class)->create(label: 'Routes', members: [$agent, $child]);

        $data = AssignmentReceiptData::new(
            InboxSubject::of($chatId),
            hash('sha256', 'request'),
            hash('sha256', 'Read the routes.'),
        );

        $command = new AssignSubagentCommand($agent->id, $child->id, $shared->id, 'Read the routes.', $data);

        $this->asActor($agent, fn () => $this->dispatch($command));

        return [$child, $shared->id];
    }
}
