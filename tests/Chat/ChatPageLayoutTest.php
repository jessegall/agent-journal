<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\CreateChatPin\CreateChatPinCommand;
use Domain\Chat\Contracts\ChatApi;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\CreateChatPinData;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Domain\Chat\Tests\Support\OpenChatPage;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\Commands\AwaitProcess\AwaitProcessCommand;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\Queue;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * What an open chat page requests from the server, and what it does not: an event, here or in another chat, has only the
 * pieces read again that show it.
 */
#[TestSubject(ChatPageLayout::class)]
final class ChatPageLayoutTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsInbox;
    use SeedsToolCalls;

    /**
     * The value that prints what each step costs, for a comparison of two versions of the code.
     */
    private const string MEASURE = 'JOURNAL_MEASURE_CHAT_RELOADS';

    /**
     * The limits Claude's status line reports with every tool an agent finished.
     */
    private const array USAGE = [
        'journal_context_tokens' => 40_000,
        'journal_context_window' => 200_000,
        'journal_usage_limits' => [[
            'window_minutes' => 300,
            'used_percent' => 12,
            'resets_at' => 1_800_000_000,
        ]],
    ];

    private Actor $user;

    private string $chatId;

    private AgentResource $agent;

    private string $run;

    private string $taskId;

    private string $processId;

    private string $outsideChatId;

    private AgentResource $outsideAgent;

    private string $outsideRun;

    private string $outsideTaskId;

    private string $outsideProcessId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->actor();

        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('refusalFor', 'outputOf', 'usedMemoryOf')->andReturn(None::create());
        $launcher->shouldReceive('start')->andReturnTrue();

        // No agent starts to answer what the test does.
        Queue::fake();

        $this->agent = $this->hostOn('claude');
        $this->outsideAgent = $this->hostOn('claude');

        [$this->chatId, $this->run, $this->taskId, $this->processId] = $this->busyChat($this->agent, 'here');

        [$this->outsideChatId, $this->outsideRun, $this->outsideTaskId, $this->outsideProcessId] = $this->busyChat(
            $this->outsideAgent,
            'elsewhere',
        );
    }

    /**
     * @param  string  $step
     * @param  list<string>  $expected
     */
    #[DataProvider('steps')]
    public function test_the_page_reads_only_the_pieces_that_show_what_happens(string $step, array $expected): void
    {
        $this->assertSame($expected, $this->readsFor($step, route('chats.show', $this->chatId)));
    }

    public function test_a_command_of_the_agent_brings_its_own_line_to_the_page(): void
    {
        $page = OpenChatPage::open($this, route('chats.show', $this->chatId));

        $this->assertSame([], $page->readsFor($this->runCommandHere(...)));
        $this->assertContains('.ChatStepShown', $page->broadcastNames);
    }

    public function test_a_line_of_the_agent_comes_to_the_page_by_itself(): void
    {
        $page = OpenChatPage::open($this, route('chats.show', $this->chatId));

        $page->readsFor($this->sendMessageAgentReads(...));

        $this->assertSame([], $page->readsFor($this->writeLineHere(...)));
        $this->assertContains('.ChatMessageShown', $page->broadcastNames);
    }

    public function test_a_line_of_the_user_is_read_once(): void
    {
        $page = OpenChatPage::open($this, route('chats.show', $this->chatId));

        $this->assertContains('newestEntries', $page->readsFor($this->sendMessageAgentReads(...)));
        $this->assertSame([], $page->staleAfterRead);
    }

    /**
     * @param  string  $route
     * @param  string  $step
     * @param  list<string>  $expected
     */
    #[DataProvider('panelSteps')]
    public function test_a_panel_beside_the_chat_reads_only_what_shows_what_happens(
        string $route,
        string $step,
        array $expected,
    ): void {
        $records = [
            'chats.tasks.show' => $this->taskId,
            'chats.terminal.show' => $this->processId,
        ];

        $address = route($route, array_filter([$this->chatId, $records[$route] ?? null]));

        $this->assertSame($expected, $this->readsFor($step, $address));
    }

    /**
     * The pieces the page at the address reads again after the step.
     *
     * @param  string  $step
     * @param  string  $address
     * @return list<string>
     */
    private function readsFor(string $step, string $address): array
    {
        $page = OpenChatPage::open($this, $address);

        // The first read settles what the visit did not bring, and the agent has the message, which ends its first start.
        $page->readsFor($this->sendMessageAgentReads(...));

        [$requests, $bytes] = [$page->requests, $page->bytes];
        $read = $page->readsFor(fn (): mixed => $this->{$step}());

        if (getenv(self::MEASURE) === '1') {
            fwrite(STDOUT, json_encode([
                'page' => $address,
                'step' => $step,
                'requests' => $page->requests - $requests,
                'bytes' => $page->bytes - $bytes,
                'pieces' => $read,
                'broadcasts' => array_values(array_unique($page->broadcastNames)),
            ], JSON_THROW_ON_ERROR)."\n");
        }

        return $read;
    }

    /**
     * What happens, with the pieces that show it.
     *
     * @return iterable<string, array{string, list<string>}>
     */
    public static function steps(): iterable
    {
        yield 'a command of the agent of the chat' => ['runCommandHere', []];
        yield 'a command of another agent' => ['runCommandElsewhere', []];
        yield 'a tool of a native agent' => ['useToolOfNative', []];
        yield 'the docked task changes' => ['changeTaskHere', ['dock', 'dockOverflow', 'newestEntries']];
        yield 'another task changes' => ['changeTaskElsewhere', []];
        yield 'another document is written' => ['writeDocumentElsewhere', []];
        yield 'another question is asked' => ['createQuestionElsewhere', []];
        yield 'the docked process ends' => ['endProcessHere', ['dock', 'dockOverflow', 'newestEntries']];
        yield 'another process ends' => ['endProcessElsewhere', []];
        yield 'the agent waits' => ['waitHere', ['agentBar']];
        yield 'another agent waits' => ['waitElsewhere', []];
        yield 'a line of the agent' => ['writeLineHere', []];
        yield 'a line in another chat' => ['writeElsewhere', []];
        yield 'a pin in the chat' => ['pinHere', ['pins']];
        yield 'a pin in another chat' => ['pinElsewhere', []];
    }

    /**
     * A panel by its route and what happens, with the pieces that show it.
     *
     * @return iterable<string, array{string, string, list<string>}>
     */
    public static function panelSteps(): iterable
    {
        // The older cards of the dock are read in the same request, as they change with the dock.
        $shown = ['dock', 'dockOverflow', 'newestEntries'];

        yield 'tasks, a listed one changes' => [
            'chats.tasks',
            'changeTaskHere',
            ['dock', 'dockOverflow', 'items', 'newestEntries'],
        ];

        yield 'tasks, another one changes' => ['chats.tasks', 'changeTaskElsewhere', []];
        yield 'tasks, another command' => ['chats.tasks', 'runCommandElsewhere', []];
        yield 'tasks, a command here' => ['chats.tasks', 'runCommandHere', []];

        yield 'a task, it changes' => [
            'chats.tasks.show',
            'changeTaskHere',
            [...$shown, 'record', 'recordActions', 'recordSettings', 'timeline'],
        ];

        yield 'a task, another one changes' => ['chats.tasks.show', 'changeTaskElsewhere', []];
        yield 'questions, another one is asked' => ['chats.questions', 'createQuestionElsewhere', []];
        yield 'documents, another one is written' => ['chats.documents', 'writeDocumentElsewhere', []];
        yield 'terminal, a command here' => ['chats.terminal', 'runCommandHere', ['items']];
        yield 'terminal, another command' => ['chats.terminal', 'runCommandElsewhere', []];
        yield 'processes, one ends' => ['chats.processes', 'endProcessHere', [...$shown, 'processes']];
        yield 'processes, a command here' => ['chats.processes', 'runCommandHere', []];
        yield 'a process, it ends' => ['chats.terminal.show', 'endProcessHere', [...$shown, 'process']];
        yield 'a process, another one ends' => ['chats.terminal.show', 'endProcessElsewhere', []];
        yield 'activity, a line in another chat' => ['chats.activity', 'writeElsewhere', []];
    }

    /**
     * A chat of the viewer and the agent, whose run is in the middle of a turn, with a task and a running process docked:
     * the ids of all four.
     *
     * @param  AgentResource  $agent
     * @param  string  $name
     * @return array{string, string, string, string}
     */
    private function busyChat(AgentResource $agent, string $name): array
    {
        $chat = $this->openInbox($name, [$this->user, $agent]);
        $run = $this->startChatRun($agent, $chat->id, $name);
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Socket', brief: 'It drops.')));

        $record = RecordReference::to(Task::class, $task->id);

        $this->dispatch(new CreateChatMarkCommand($chat->id, CreateChatMarkData::ofRecord($record)));
        $this->domain(ChatApi::class)->dockRecord($chat->id, $record);
        $this->enterChatRun($run);

        $process = $this->asActor($agent, fn (): mixed => $this->dispatch(
            new CreateBackgroundProcessCommand(CreateBackgroundProcessData::new('tests', 'composer test')),
        ));

        $this->domain(ChatApi::class)->dockRecord($chat->id, RecordReference::to(Process::class, $process->id));

        // The first tool of a turn begins it, which shows in several places: what is measured happens after it.
        $this->runCommand($run, 'toolu-first');

        return [$chat->id, $run, $task->id, $process->id];
    }

    /**
     * Sends a message to the chat, which its agent reads as it uses its next tool.
     */
    private function sendMessageAgentReads(): void
    {
        $this->domain(InboxesApi::class)->send($this->chatId, 'Hello');

        $this->runCommand($this->run, 'toolu-reading');
    }

    /**
     * @return void
     */
    private function runCommandHere(): void
    {
        $this->runCommand($this->run, 'toolu-second');
    }

    /**
     * @return void
     */
    private function runCommandElsewhere(): void
    {
        $this->runCommand($this->outsideRun, 'toolu-second');
    }

    /**
     * Runs a short command from its request to its end, with the usage its driver reports.
     */
    private function runCommand(string $runId, string $callId): void
    {
        $call = [
            'tool_use_id' => $callId,
            'tool_input' => ['command' => 'ls'],
        ];

        $this->play($runId, 'claude', 'shell command', changes: $call);
        $this->play($runId, 'claude', 'tool finished', changes: [...$call, ...self::USAGE]);
    }

    /**
     * @return void
     */
    private function useToolOfNative(): void
    {
        $this->play($this->run, 'claude', 'subagent tool call');
    }

    /**
     * @return void
     */
    private function changeTaskHere(): void
    {
        $this->dispatch(new UpdateTaskCommand($this->taskId, UpdateTaskData::new(title: 'Sockets')));
    }

    /**
     * @return void
     */
    private function changeTaskElsewhere(): void
    {
        $this->dispatch(new UpdateTaskCommand($this->outsideTaskId, UpdateTaskData::new(title: 'Sockets')));
    }

    /**
     * @return void
     */
    private function writeDocumentElsewhere(): void
    {
        $this->dispatch(new CreateDocumentCommand(CreateDocumentData::new('Notes', 'Some words.')));
    }

    /**
     * @return void
     */
    private function createQuestionElsewhere(): void
    {
        $data = CreateQuestionData::new('Which one?', 'It matters later.');

        $this->asActor($this->outsideAgent, fn (): mixed => $this->dispatch(new CreateQuestionCommand($data)));
    }

    /**
     * @return void
     */
    private function endProcessHere(): void
    {
        $this->dispatch(new FinishProcessCommand($this->processId, FinishProcessData::new(0, 'ok')));
    }

    /**
     * @return void
     */
    private function endProcessElsewhere(): void
    {
        $this->dispatch(new FinishProcessCommand($this->outsideProcessId, FinishProcessData::new(0, 'ok')));
    }

    /**
     * @return void
     */
    private function waitHere(): void
    {
        $this->waitIn($this->agent, $this->chatId, $this->processId);
    }

    /**
     * @return void
     */
    private function waitElsewhere(): void
    {
        $this->waitIn($this->outsideAgent, $this->outsideChatId, $this->outsideProcessId);
    }

    /**
     * Has the agent wait for its process in the chat.
     */
    private function waitIn(AgentResource $agent, string $chatId, string $processId): void
    {
        $this->asActor($agent, fn (): mixed => $this->dispatch(new AwaitProcessCommand($processId, new Some($chatId))));
    }

    /**
     * @return void
     */
    private function pinHere(): void
    {
        $this->pinIn($this->chatId);
    }

    /**
     * @return void
     */
    private function pinElsewhere(): void
    {
        $this->pinIn($this->outsideChatId);
    }

    /**
     * @param  string  $chatId
     * @return void
     */
    private function pinIn(string $chatId): void
    {
        $this->dispatch(new CreateChatPinCommand($chatId, CreateChatPinData::new('The page', 'https://example.com')));
    }

    /**
     * @return void
     */
    private function writeLineHere(): void
    {
        $this->writeLine($this->agent, $this->chatId);
    }

    /**
     * @return void
     */
    private function writeElsewhere(): void
    {
        $this->writeLine($this->outsideAgent, $this->outsideChatId);
    }

    /**
     * Has the agent write a line in the chat that answers nobody.
     */
    private function writeLine(AgentResource $agent, string $chatId): void
    {
        $this->asActor($agent, fn (): mixed => $this->domain(InboxesApi::class)->send($chatId, 'I look at the log.'));
    }
}
