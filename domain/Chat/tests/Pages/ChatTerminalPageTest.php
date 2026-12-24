<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\FinishProcessData;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Enums\ChatTerminalPrompt;
use Domain\Chat\Http\Pages\ChatTerminalPage;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Inertia\Testing\ReloadRequest;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ChatTerminalPage::class)]
final class ChatTerminalPageTest extends EngineTestCase
{
    use SeedsToolCalls;

    public function test_the_terminal_lists_the_commands_and_the_files_read_newest_last_each_with_its_prompt(): void
    {
        [$chatId, $runId] = $this->chatWithRun();

        $this->useTool($runId, 'Bash', ToolType::Shell, 'ls '.self::RUN_FOLDER.'/src');
        $this->useTool($runId, 'Task', ToolType::Subagent, 'Read the tests');
        $this->useTool($runId, 'ToolSearch', ToolType::Read);
        $this->useTool($runId, 'Read', ToolType::Read, self::RUN_FOLDER.'/src/A.php');
        $this->useTool($runId, 'mcp__journal__tasks_create', ToolType::Journal, 'Fix the socket');
        $this->useTool($runId, 'Bash', ToolType::Shell, 'journal task list');

        $this->get(route('chats.terminal', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', ChildScreen::of(ChatTerminalPage::class)->key)
            ->has('items', 3)
            ->where('items.0.prompt', ChatTerminalPrompt::Shell->value)
            ->where('items.0.text', 'ls src')
            ->where('items.1.prompt', ChatTerminalPrompt::File->value)
            ->where('items.1.text', 'src/A.php')
            ->where('items.2.prompt', ChatTerminalPrompt::Journal->value)
            ->where('items.2.refusal', null));
    }

    public function test_a_command_shows_what_it_printed_and_why_the_journal_refused_it(): void
    {
        [$chatId, $runId] = $this->chatWithRun();

        $this->finishTool($runId, 'toolu-1', ['command' => 'ls'], [
            'stdout' => "a.txt\n",
            'stderr' => '',
        ]);

        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: None::create(),
            toolSummary: new Some('rm -rf /'),
        );

        $response = new HookResponse(HookDecision::Deny, new Some('Not allowed.'));

        $this->dispatch(new RecordHookCallCommand($runId, $call, $response));

        $terminal = $this->get(route('chats.terminal', ['inbox' => $chatId]));

        $terminal->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('items.0.output', null)
            ->where('items.0.isOutputLeftOut', true)
            ->where('items.1.isOutputLeftOut', false)
            ->where('items.1.refusal', 'Not allowed.')
            ->missing('terminalOutputs'));

        $this->readOutputs($chatId, $terminal, ['items.0.key'])->assertInertia(
            static fn (AssertableInertia $page) => $page
                ->has('terminalOutputs', 1)
                ->where('terminalOutputs.0.output', 'a.txt'),
        );
    }

    public function test_a_process_the_agent_started_stands_between_its_commands_with_what_it_printed(): void
    {
        [$chatId, $runId] = $this->chatWithRun();
        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('refusalFor')->andReturn(None::create());
        $launcher->shouldReceive('outputOf')->andReturn(None::create());
        $launcher->shouldReceive('start')->andReturnTrue();

        $this->useTool($runId, 'Bash', ToolType::Shell, 'ls');

        $this->enterChatRun($runId);

        $process = $this->dispatch(
            new CreateBackgroundProcessCommand(CreateBackgroundProcessData::new('server', 'npm start')),
        );

        $this->dispatch(new FinishProcessCommand($process->id, FinishProcessData::new(output: 'ready')));

        $this->useTool($runId, 'Bash', ToolType::Shell, 'pwd');

        $terminal = $this->get(route('chats.terminal', ['inbox' => $chatId]));

        $terminal->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('items', 3)
            ->where('items.1.key', $process->id)
            ->where('items.0.processLabel', null)
            ->where('items.1.processLabel', __('core.process.number', ['number' => $process->number->get()]))
            ->where('items.1.text', $process->command)
            ->where('items.1.isOutputLeftOut', true));

        $this->readOutputs($chatId, $terminal, ['items.0.key', 'items.1.key'])->assertInertia(
            static fn (AssertableInertia $page) => $page
                ->has('terminalOutputs', 2)
                ->where('terminalOutputs.1.output', 'ready'),
        );
    }

    /**
     * What the lines printed, as the page reads it once the viewer opens them.
     *
     * @param  string  $chatId
     * @param  TestResponse<Response>  $terminal
     * @param  list<string>  $keyPaths  where the keys of the lines stand in the page
     * @return TestResponse<Response>
     */
    private function readOutputs(string $chatId, TestResponse $terminal, array $keyPaths): TestResponse
    {
        $keys = array_map($terminal->inertiaProps(...), $keyPaths);
        $page = $terminal->viewData('page');

        $address = route('chats.terminal', [
            'inbox' => $chatId,
            'outputs' => implode(',', $keys),
        ]);

        return (new ReloadRequest($address, $page['component'], $page['version'], only: 'terminalOutputs'))();
    }

    /**
     * @return array{string, string}
     */
    private function chatWithRun(): array
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor]);

        return [$chat->id, $this->startChatRun($actor, $chat->id)];
    }
}
