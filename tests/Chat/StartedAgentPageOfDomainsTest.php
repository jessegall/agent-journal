<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Http\Cards\StartedAgentsCard;
use Domain\Chat\Http\Pages\StartedAgentPage;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Inertia\Testing\ReloadRequest;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SwitchesPages;

#[TestSubject(StartedAgentPage::class)]
final class StartedAgentPageOfDomainsTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsToolCalls;
    use SwitchesPages;

    public function test_a_journal_children_chat_page_shows_its_cards_and_keeps_the_reader(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId, $chatId] = $this->familyInChat();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Read the routes', brief: '')));
        $text = "Which routes for `task:{$task->id}`?\n\n```text\nGET /routes\n```";
        $link = 'href="'.route('tasks.show', $task->id).'">task '.$task->number.'</a>';

        $this->asActor($child, fn () => $this->domain(InboxesApi::class)->send($inboxId, $text));

        $this->runTwoCommands($child, $inboxId);

        $this->open($chatId, $child, 'chats.subagents.chat')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('childTab', 'chat')
            ->where('panel.openKey', ChildScreen::of(StartedAgentsCard::class)->key)
            ->where('child.parentName', $parent->name)
            ->has('childMessages', 2)
            ->where('childMessages.0.isOwn', true)
            ->where('childMessages.1.isOwn', false)
            ->where('childMessages.1.isByAssignee', true)
            ->where('childMessages.1.author.name', $child->name)
            ->where('childMessages.1.text', "Which routes for task {$task->number}? GET /routes")
            ->where('childMessages.1.html', static fn (string $html): bool => str_contains($html, $link))
            ->where(
                'childMessages.1.textBlocks.0.html',
                static fn (string $html): bool => str_contains($html, $link),
            ));

        $this->open($chatId, $child, 'chats.subagents.activity')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('childActivity.0.words', 'php artisan test')
            ->where('childActivity.0.isRawCommand', true)
            ->where('childActivity.0.failure', __('chat.pages.started_agents.did.failed'))
            ->where('childActivity.1.words', 'Search the routes')
            ->where('childActivity.1.isRawCommand', false)
            ->where('childActivity.1.failure', null)
            ->where('childActivity.1.opensToCall', true)
            ->missing('childActivity.1.command')
            ->missing('childCalls'));
    }

    public function test_the_terminal_of_a_child_leaves_long_output_out_until_it_is_requested(): void
    {
        Queue::fake();

        [, $child, $inboxId, $chatId] = $this->familyInChat();

        $this->runTwoCommands($child, $inboxId);

        $terminal = $this->open($chatId, $child, 'chats.subagents.terminal');

        $terminal->assertInertia(fn (AssertableInertia $page) => $page
            ->has('childCommands', 2)
            ->where('childCommands.0.output', null)
            ->where('childCommands.0.isOutputLeftOut', true)
            ->where('childCommands.1.isOutputLeftOut', false)
            ->where('childCommands.1.text', 'php artisan test'));

        $address = [
            'inbox' => $chatId,
            'record' => $child->id,
            'call' => $terminal->inertiaProps('childCommands.0.key'),
        ];

        $page = $terminal->viewData('page');

        $reload = new ReloadRequest(
            route('chats.subagents.terminal', $address),
            $page['component'],
            $page['version'],
            only: 'childCalls',
        );

        $reload()->assertInertia(fn (AssertableInertia $page) => $page
            ->has('childCalls', 1)
            ->where('childCalls.0.key', $address['call'])
            ->where('childCalls.0.command.text', 'grep x')
            ->where('childCalls.0.command.output', 'ten'));

        $outputs = new ReloadRequest(
            route('chats.subagents.terminal', [
                'inbox' => $chatId,
                'record' => $child->id,
                'outputs' => $address['call'],
            ]),
            $page['component'],
            $page['version'],
            only: 'terminalOutputs',
        );

        $outputs()->assertInertia(fn (AssertableInertia $page) => $page
            ->has('terminalOutputs', 1)
            ->where('terminalOutputs.0.output', 'ten'));
    }

    /**
     * Runs a command that ends well and one that fails, in a new run of the agent.
     */
    private function runTwoCommands(AgentResource $child, string $inboxId): void
    {
        $runId = $this->startChatRun($child, $inboxId);

        $this->runCommand($runId, 'grep x', 'Search the routes', ['tool_response' => ['stdout' => 'ten']]);
        $this->runCommand($runId, 'php artisan test', '', ['hook_event_name' => 'PostToolUseFailure']);
    }

    /**
     * Records a command the run used, with the agent's own words for it.
     *
     * @param  string  $runId
     * @param  string  $command
     * @param  string  $purpose
     * @param  array<string, mixed>  $finish  what the call made as it finished holds
     */
    private function runCommand(string $runId, string $command, string $purpose, array $finish = []): void
    {
        $this->useClaudeTool($runId, 'Bash', ToolType::Shell, $command, ['description' => $purpose], $finish);
    }

    /**
     * Records a tool the run used and finished, as Claude reports it.
     *
     * @param  string  $runId
     * @param  string  $toolName
     * @param  ToolType  $type
     * @param  string  $detail
     * @param  array<string, string>  $input
     * @param  array<string, mixed>  $finish
     */
    private function useClaudeTool(
        string $runId,
        string $toolName,
        ToolType $type,
        string $detail,
        array $input = [],
        array $finish = [],
    ): void {
        $payload = [
            'tool_name' => $toolName,
            'tool_use_id' => Str::ulid()->toString(),
        ];

        $calls = [
            'PreToolUse' => [
                ...$payload,
                'tool_input' => $input,
            ],
            'PostToolUse' => [...$payload, ...$finish],
        ];

        foreach ($calls as $event => $given) {
            $call = new HookCall($event, $given, $type, toolName: new Some($toolName), toolSummary: new Some($detail));

            $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));
        }
    }

    /**
     * An agent that started a child agent of the journal in the chat of the signed-in user: the two, their inbox and
     * the chat.
     *
     * @return array{AgentResource, AgentResource, string, string}
     */
    private function familyInChat(): array
    {
        $actor = $this->actor();
        $accountId = $this->codexAccount('Agents');
        $parent = $this->agentOn($accountId);
        $child = $this->agentOn($accountId);
        $chat = $this->openInbox('Talk', [$actor, $parent]);
        $inbox = $this->openInbox('Routes', [$parent, $child]);
        $data = AssignmentReceiptData::new(InboxSubject::of($chat->id), hash('sha256', 'a'), hash('sha256', 'b'));
        $assign = new AssignAgentCommand($parent->id, $child->id, $inbox->id, 'Read the routes.', $data);

        $this->asActor($parent, fn () => $this->dispatch($assign));

        return [$parent, $child, $inbox->id, $chat->id];
    }

    /**
     * Opens the child agent beside the chat.
     *
     * @param  string  $chatId
     * @param  AgentResource  $child
     * @param  string  $routeName
     * @return TestResponse<Response>
     */
    private function open(
        string $chatId,
        AgentResource $child,
        string $routeName = 'chats.subagents.show',
    ): TestResponse {
        return $this->get(route($routeName, [
            'inbox' => $chatId,
            'record' => $child->id,
        ]));
    }
}
