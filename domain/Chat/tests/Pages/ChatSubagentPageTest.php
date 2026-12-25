<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Support\SafeMarkdown;
use Domain\Chat\Entries\SubagentStateReader;
use Domain\Chat\Http\Cards\SubagentsCard;
use Domain\Chat\Http\Pages\ChatSubagentPage;
use Domain\Chat\Support\SubagentFactWriter;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\Commands\AssignSubagent\AssignSubagentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Enums\SubagentStatus;
use Domain\Core\Agents\Http\Menus\SubagentMenu;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Inertia\Testing\ReloadRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;
use Tests\Support\SwitchesPages;
use Tests\Support\TimeLimits\TimeLimit;

#[PageTest(ChatSubagentPage::class)]
final class ChatSubagentPageTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsAccounts;
    use SeedsToolCalls;
    use SwitchesPages;

    #[TimeLimit(seconds: 5, reason: 'Replays native subagent hooks and renders its full reader.')]
    public function test_a_running_child_shows_its_work_what_it_does_now_and_the_files_it_changed(): void
    {
        [$chatId, $runId] = $this->hostInChat();

        $this->play($runId, 'claude', 'subagent launch');
        $this->play($runId, 'claude', 'subagent start');
        $this->play($runId, 'claude', 'subagent tool call');

        $this->writeFile($runId, self::RUN_FOLDER.'/routes.php');

        $child = $this->newestSubagentIn($chatId);
        $runsOn = SubagentFactWriter::ofModel($child);

        $this->open($chatId, $child)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', ChildScreen::of(SubagentsCard::class)->key)
            ->where('panel.backHref', route('chats.subagents', ['inbox' => $chatId]))
            ->where('subagentTab', 'overview')
            ->has('subagentTabs', 5)
            ->where(
                'subagentTabs.0.href',
                route('chats.subagents.overview', [
                    'inbox' => $chatId,
                    'record' => $child->id,
                ]),
            )
            ->where('subagent.reader.title', $child->name)
            ->where(
                'subagent.reader.facts.1',
                str_contains(?, self::RECORDED_TITLE),
            )
            ->where('subagent.reader.facts.1', static fn (string $facts): bool => str_contains($facts, $runsOn))
            ->where('subagent.reader.state.label', SubagentStatus::Running->label())
            ->where('subagent.reader.contextMenu.mark', SubagentMenu::reference($child->id)->mark)
            ->where('subagent.now.status', SubagentStatus::Running->value)
            ->where('subagent.now.label', __('chat.agent_bar.thinking_label'))
            ->where('subagent.now.runningSince', null)
            ->where('subagentOverview.reportHtml', null)
            ->where('subagent.stop', null)
            ->where('subagentOverview.work', self::RECORDED_WORK)
            ->has('subagentOverview.activity', 2)
            ->where(
                'subagentOverview.activity.1.words',
                trans_choice('chat.pages.subagents.did.read', 1, ['name' => 'notes.txt']),
            )
            ->has('subagentOverview.records', 0)
            ->has('subagentOverview.log', 0)
            ->missing('subagentFiles'));

        $this->open($chatId, $child, 'chats.subagents.files')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('subagentFiles', 1)
            ->where('subagentFiles.0.path', 'routes.php')
            ->missing('subagentFiles.0.edits'));
    }

    public function test_a_subagent_names_the_account_it_runs_on_on_its_page_and_where_it_starts(): void
    {
        Queue::fake();

        [, $child, , $chatId] = $this->familyInChat();
        $namesAccount = str_contains(?, ' · Agents · ');

        $this->open($chatId, $child)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('subagent.reader.facts.1', $namesAccount));

        $states = $this->app->make(SubagentStateReader::class)->statesOf(new Collection([$child]));

        $this->assertTrue($namesAccount($states[$child->id]->facts));
    }

    public function test_a_file_in_the_worktree_of_the_child_goes_by_its_path_from_there(): void
    {
        [$chatId, $runId] = $this->hostInChat();

        $this->play($runId, 'claude', 'subagent start');

        $this->writeFile($runId, self::RUN_FOLDER.'/.claude/worktrees/agent-redacted/domain/Chat/x.vue');

        $child = $this->newestSubagentIn($chatId);

        $this->open($chatId, $child, 'chats.subagents.files')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('subagentFiles.0.path', 'domain/Chat/x.vue'));

        $this->open($chatId, $child, 'chats.subagents.activity')->assertInertia(fn (AssertableInertia $page) => $page
            ->where(
                'subagentActivity.0.words',
                trans_choice('chat.pages.subagents.did.write', 1, ['name' => 'x.vue']),
            ));
    }

    /**
     * The tab address and the child it opens below the subagent.
     *
     * @return array<string, array{string, string}>
     */
    public static function tabs(): array
    {
        return [
            'overview' => ['chats.subagents.overview', 'overview'],
            'chat' => ['chats.subagents.chat', 'chat'],
            'activity' => ['chats.subagents.activity', 'activity'],
            'files' => ['chats.subagents.files', 'files'],
            'terminal' => ['chats.subagents.terminal', 'terminal'],
        ];
    }

    #[DataProvider('tabs')]
    public function test_a_subagent_tab_opens_directly_in_its_parent_panel(string $routeName, string $tab): void
    {
        [$chatId, $runId] = $this->hostInChat();

        $this->play($runId, 'claude', 'subagent start');

        $child = $this->newestSubagentIn($chatId);

        $this->open($chatId, $child, $routeName)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('subagentTab', $tab)
            ->where('subagent.key', $child->id)
            ->where('panel.openKey', ChildScreen::of(SubagentsCard::class)->key));
    }

    #[TimeLimit(seconds: 5, reason: 'Records a Codex hook and renders the subagent page before and after the command.')]
    public function test_a_codex_subagent_shows_its_running_command_and_then_thinks(): void
    {
        Queue::fake();

        [, $child, $inboxId, $chatId] = $this->familyInChat();
        $run = $this->startChatRun($child, $inboxId, driver: AppServerDriver::class);
        $changes = ['tool_use_id' => 'command-live'];

        $this->play($run, 'codex', 'shell command', changes: $changes);

        $this->open($chatId, $child)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('subagent.now.label', __('chat.agent_bar.working_label'))
            ->where('subagent.now.line', static fn (string $line): bool => ! str_contains($line, 'echo hello'))
            ->where('subagent.now.runningSince', is_string(?)));

        $this->play($run, 'codex', 'tool finished', changes: $changes);

        $this->open($chatId, $child)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('subagent.now.label', __('chat.agent_bar.thinking_label'))
            ->where('subagent.now.runningSince', null));
    }

    public function test_a_finished_child_shows_what_it_wrote_as_its_result(): void
    {
        [$chatId, $runId] = $this->hostInChat();

        $this->play($runId, 'claude', 'subagent start');
        $this->play($runId, 'claude', 'subagent stop');

        $this->open($chatId, $this->newestSubagentIn($chatId))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('subagent.reader.state.label', SubagentStatus::Finished->label())
            ->where('subagentOverview.reportHtml', SafeMarkdown::htmlOf('two'))
            ->where('subagent.now', null));
    }

    public function test_an_interrupted_child_says_why_it_has_no_result(): void
    {
        [$chatId, $runId] = $this->hostInChat();

        $this->play($runId, 'claude', 'subagent start');

        $this->dispatch(new EndDriverRunCommand($runId));

        $this->open($chatId, $this->newestSubagentIn($chatId))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('subagent.reader.state.label', SubagentStatus::Interrupted->label())
            ->where('subagent.now.status', SubagentStatus::Interrupted->value)
            ->where('subagent.now.label', SubagentStatus::Interrupted->label())
            ->where('subagent.now.line', __('chat.pages.subagents.interrupted_reason')));
    }

    #[TimeLimit(seconds: 5, reason: 'Records subagent messages and tool calls and renders their child page together.')]
    public function test_stop_of_a_running_subagent_is_there_for_who_writes_in_the_chat_and_not_for_who_reads_along(): void
    {
        Queue::fake();

        [, $child, $inboxId, $chatId] = $this->familyInChat();
        $reader = $this->newActor();

        $this->dispatch(new AddInboxMemberCommand($chatId, $reader->actorId(), InboxAccess::Read));
        $runId = $this->startChatRun($child, $inboxId);

        $this->runCommand($runId, 'grep x', 'Search the routes', ['tool_response' => ['stdout' => 'ten']]);

        $this->open($chatId, $child)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('subagent.stop.label', __('chat.pages.subagents.stop')));

        $this->actingAs($reader);
        $this->current()->actAs($reader);

        $this->open($chatId, $child)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('subagent.stop', null));
    }

    public function test_a_journal_subagents_chat_page_shows_its_cards_and_keeps_the_reader(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId, $chatId] = $this->familyInChat();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Read the routes', brief: '')));
        $text = "Which routes for `task:{$task->id}`?\n\n```text\nGET /routes\n```";
        $link = 'href="'.route('tasks.show', $task->id).'">task '.$task->number.'</a>';

        $this->asActor($child, fn () => $this->domain(InboxesApi::class)->send($inboxId, $text));

        $runId = $this->startChatRun($child, $inboxId);

        $this->runCommand($runId, 'grep x', 'Search the routes', ['tool_response' => ['stdout' => 'ten']]);
        $this->runCommand($runId, 'php artisan test', '', ['hook_event_name' => 'PostToolUseFailure']);

        $this->open($chatId, $child, 'chats.subagents.chat')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('subagentTab', 'chat')
            ->where('panel.openKey', ChildScreen::of(SubagentsCard::class)->key)
            ->where('subagent.parentName', $parent->name)
            ->has('subagentMessages', 2)
            ->where('subagentMessages.0.isOwn', true)
            ->where('subagentMessages.1.isOwn', false)
            ->where('subagentMessages.1.isBySubagent', true)
            ->where('subagentMessages.1.author.name', $child->name)
            ->where('subagentMessages.1.text', $text)
            ->where('subagentMessages.1.html', static fn (string $html): bool => str_contains($html, $link))
            ->where(
                'subagentMessages.1.textBlocks.0.html',
                static fn (string $html): bool => str_contains($html, $link),
            ));

        $this->open($chatId, $child, 'chats.subagents.activity')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('subagentActivity.0.words', 'php artisan test')
            ->where('subagentActivity.0.isRawCommand', true)
            ->where('subagentActivity.0.failure', __('chat.pages.subagents.did.failed'))
            ->where('subagentActivity.1.words', 'Search the routes')
            ->where('subagentActivity.1.isRawCommand', false)
            ->where('subagentActivity.1.failure', null)
            ->where('subagentActivity.1.opensToCall', true)
            ->missing('subagentActivity.1.command')
            ->missing('subagentCalls'));

        $terminal = $this->open($chatId, $child, 'chats.subagents.terminal');

        $terminal->assertInertia(fn (AssertableInertia $page) => $page
            ->has('subagentCommands', 2)
            ->where('subagentCommands.0.output', null)
            ->where('subagentCommands.0.isOutputLeftOut', true)
            ->where('subagentCommands.1.isOutputLeftOut', false)
            ->where('subagentCommands.1.text', 'php artisan test'));

        $address = [
            'inbox' => $chatId,
            'record' => $child->id,
            'call' => $terminal->inertiaProps('subagentCommands.0.key'),
        ];

        $page = $terminal->viewData('page');

        $reload = new ReloadRequest(
            route('chats.subagents.terminal', $address),
            $page['component'],
            $page['version'],
            only: 'subagentCalls',
        );

        $reload()->assertInertia(fn (AssertableInertia $page) => $page
            ->has('subagentCalls', 1)
            ->where('subagentCalls.0.key', $address['call'])
            ->where('subagentCalls.0.command.text', 'grep x')
            ->where('subagentCalls.0.command.output', 'ten'));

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

    public function test_a_journal_tool_opens_to_what_it_was_given_and_answered(): void
    {
        Queue::fake();

        [, $child, $inboxId, $chatId] = $this->familyInChat();

        $runId = $this->startChatRun($child, $inboxId);
        $input = ['query' => 'routes'];
        $output = ['title' => 'Read the routes'];

        $this->finishTool($runId, 'call-1', $input, $output, 'mcp__journal__search', ToolType::Journal);

        $activity = $this->open($chatId, $child, 'chats.subagents.activity');

        $activity->assertInertia(fn (AssertableInertia $page) => $page
            ->where('subagentActivity.0.opensToCall', true)
            ->missing('subagentActivity.0.input')
            ->missing('subagentCalls'));

        $address = [
            'inbox' => $chatId,
            'record' => $child->id,
            'call' => $activity->inertiaProps('subagentActivity.0.key'),
        ];

        $page = $activity->viewData('page');
        $href = route('chats.subagents.activity', $address);
        $reload = new ReloadRequest($href, $page['component'], $page['version'], only: 'subagentCalls');

        $reload()->assertInertia(fn (AssertableInertia $page) => $page
            ->has('subagentCalls', 1)
            ->where('subagentCalls.0.input', json_encode($input, JSON_PRETTY_PRINT))
            ->where(
                'subagentCalls.0.output',
                str_contains(?, 'Read the routes'),
            ));
    }

    public function test_a_long_command_comes_short_with_its_line_and_whole_once_the_line_opens(): void
    {
        Queue::fake();

        [, $child, $inboxId, $chatId] = $this->familyInChat();

        $runId = $this->startChatRun($child, $inboxId);
        $command = 'php vendor/bin/phpunit '.str_repeat('tests/Http/ListPageTest.php ', 40);

        $this->runCommand($runId, $command, '');

        $activity = $this->open($chatId, $child, 'chats.subagents.activity');
        $line = $activity->inertiaProps('subagentActivity.0');

        $this->assertStringStartsWith(Str::before($line['words'], '…'), $command);
        $this->assertLessThan(Str::length($command) / 4, Str::length($line['words']));

        $address = [
            'inbox' => $chatId,
            'record' => $child->id,
            'call' => $line['key'],
        ];

        $page = $activity->viewData('page');
        $href = route('chats.subagents.activity', $address);
        $reload = new ReloadRequest($href, $page['component'], $page['version'], only: 'subagentCalls');

        $reload()->assertInertia(
            fn (AssertableInertia $page) => $page->where('subagentCalls.0.command.text', $command),
        );
    }

    public function test_a_tool_of_which_nothing_is_kept_does_not_open(): void
    {
        Queue::fake();

        [, $child, $inboxId, $chatId] = $this->familyInChat();

        $runId = $this->startChatRun($child, $inboxId);

        $this->finishTool($runId, 'call-1', ['key' => 'hidden'], [], 'mcp__journal__no_such_tool', ToolType::Journal);

        $this->open($chatId, $child, 'chats.subagents.activity')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('subagentActivity', 1)
            ->where('subagentActivity.0.opensToCall', false));
    }

    public function test_files_read_in_a_row_are_one_line(): void
    {
        Queue::fake();

        [, $child, $inboxId, $chatId] = $this->familyInChat();

        $runId = $this->startChatRun($child, $inboxId);

        $this->useClaudeTool($runId, 'Read', ToolType::Read, 'a.php');
        $this->useClaudeTool($runId, 'Read', ToolType::Read, 'b.php');

        $this->runCommand($runId, 'ls', '');
        $this->useClaudeTool($runId, 'Read', ToolType::Read, 'c.php');

        $this->open($chatId, $child, 'chats.subagents.activity')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('subagentActivity', 3)
            ->where('subagentActivity.0.words', trans_choice('chat.pages.subagents.did.read', 1, ['name' => 'c.php']))
            ->where('subagentActivity.2.words', trans_choice('chat.pages.subagents.did.read', 2))
            ->where('subagentActivity.2.names', ['b.php', 'a.php']));
    }

    public function test_going_to_another_tab_brings_only_what_that_tab_shows(): void
    {
        [$chatId, $runId] = $this->hostInChat();

        $this->play($runId, 'claude', 'subagent start');

        $child = $this->newestSubagentIn($chatId);

        $address = [
            'inbox' => $chatId,
            'record' => $child->id,
        ];

        $this->freezeTime();

        $shown = $this->openWhole(route('chats.subagents.overview', $address));
        $files = route('chats.subagents.files', $address);

        $props = $this->switchTo($shown, $files)->json('props');

        $this->assertArrayNotHasKey('subagent', $props);
        $this->assertArrayNotHasKey('subagentOverview', $props);
        $this->assertArrayHasKey('subagentFiles', $props);
        $this->assertSame('files', $props['subagentTab']);
        $this->assertContains('subagent', $this->assertSameFrom($shown, $this->openWhole($files), $files));
    }

    public function test_a_subagent_of_another_chat_opens_the_chat_alone(): void
    {
        [$chatId, $runId] = $this->hostInChat();
        $other = $this->domain(InboxesApi::class)->create(label: 'Other', members: [$this->actor()]);

        $this->play($runId, 'claude', 'subagent start');
        $this->withExceptionHandling();

        $this->open($other->id, $this->newestSubagentIn($chatId))->assertRedirect(route('chats.show', $other->id));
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
     * An agent that started a subagent of the journal in the chat of the signed-in user: the two, their inbox and the
     * chat.
     *
     * @return array{AgentResource, AgentResource, string, string}
     */
    private function familyInChat(): array
    {
        $actor = $this->actor();
        $accountId = $this->codexAccount('Agents');
        $parent = $this->agentOn($accountId);
        $child = $this->agentOn($accountId);
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$actor, $parent]);
        $inbox = $inboxes->create(label: 'Routes', members: [$parent, $child]);
        $data = AssignmentReceiptData::new(InboxSubject::of($chat->id), hash('sha256', 'a'), hash('sha256', 'b'));
        $assign = new AssignSubagentCommand($parent->id, $child->id, $inbox->id, 'Read the routes.', $data);

        $this->asActor($parent, fn () => $this->dispatch($assign));

        return [$parent, $child, $inbox->id, $chat->id];
    }

    /**
     * Opens the subagent beside the chat.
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

    /**
     * A chat of the signed-in user and a host agent, with a run of the host's driver about the chat.
     *
     * @return array{string, string}
     */
    private function hostInChat(): array
    {
        $actor = $this->actor();
        $host = $this->host();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor, $host]);

        return [$chat->id, $this->startChatRun($host, $chat->id, driver: TerminalDriver::class)];
    }
}
