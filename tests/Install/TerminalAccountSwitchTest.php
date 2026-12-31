<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
use Closure;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Models\Agent;
use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Data\AllowTerminalChatContinuationData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\LinksFolders;
use Domain\Terminals\Tests\Concerns\SignsInOnMachines;
use Illuminate\Support\Facades\File;
use Override;
use Tests\Screens\JournalWalk\JournalCommandMachine;
use Tests\Screens\JournalWalk\JournalServer;
use Tests\Screens\JournalWalk\RelayedRequest;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Terminal\TerminalSession;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * An open terminal that changes account, by the installed command in a real terminal, answered by the real routes, with
 * only the driver a stand-in.
 */
#[TestSubject('domain/Terminals/resources/terminal/lib/start-again.sh')]
#[TimeLimit(90, 'it waits for a terminal that closes its program and starts it again')]
final class TerminalAccountSwitchTest extends EngineTestCase
{
    use LinksFolders;
    use SignsInOnMachines;

    private const string TOKEN = 'a-terminal-token';

    private const string SETUP_TOKEN = 'sk-ant-oat01-FAKEFAKEFAKEFAKE_fake-0001';

    /**
     * The seconds the terminal has to come where a test waits for it.
     */
    private const float WAIT_SECONDS = 40.0;

    /**
     * A Claude that notes the launcher around it, the login and the session it was started with. It keeps a session and
     * starts the waiter, as its hooks do, and runs until something ends it. One whose login is refused ends at once.
     */
    private const string DRIVER = <<<'SHELL'
        #!/bin/sh
        case " $* " in *' --help '* | *' --version '*) exit 0 ;; esac
        token=
        [ -z "${CLAUDE_CODE_OAUTH_TOKEN_FILE_DESCRIPTOR:-}" ] || token=$(cat <&"$CLAUDE_CODE_OAUTH_TOKEN_FILE_DESCRIPTOR")
        words="$* "
        resumed=
        case "$words" in *'--resume '*) resumed=${words#*--resume } && resumed=${resumed%% *} ;; esac
        printf '%s|%s|%s\n' "$JOURNAL_LAUNCHER_PID" "$token" "$resumed" >> "$HOME/starts"
        [ -z "$token" ] || [ ! -e "$HOME/refuses" ] || exit 1
        : > "$JOURNAL_DISPLAY_FOLDER/started"
        sessions="$CLAUDE_CONFIG_DIR/projects/$(printf '%s' "$PWD" | tr -c 'A-Za-z0-9' '-')"
        [ -z "$token" ] || [ ! -e "$HOME/refuses-later" ] ||
            echo '⚠ Remote managed settings failed to load (authentication rejected (401)) · no remote policy applied'
        mkdir -p "$sessions"
        [ -s "$sessions/session-1.jsonl" ] || printf '{}\n' > "$sessions/session-1.jsonl"
        sh "$JOURNAL_BUNDLE/wait-for-work.sh" claude "$CLAUDE_CONFIG_DIR" "$PWD" "$$" > /dev/null 2>&1 &
        exec tail -f /dev/null
        SHELL;

    private JournalServer $server;

    private JournalCommandMachine $machine;

    private TerminalSession|null $session = null;

    /**
     * The addresses the terminal asked, in order.
     *
     * @var list<string>
     */
    private array $asked = [];

    /**
     * How often the owner had to allow the terminal.
     */
    private int $allowedCount = 0;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // A case runs a second time in the same object, with the shell of a Mac.
        $this->session = null;
        $this->asked = [];
        $this->allowedCount = 0;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->session?->close();
        $this->machine->dispose();

        parent::tearDown();
    }

    public function test_an_open_terminal_goes_on_in_its_session_on_the_chosen_account_in_the_same_window(): void
    {
        $chat = $this->openTerminal();
        $accountId = $this->chooseAccount();

        $this->waitUntil(fn (): bool => count($this->starts()) >= 2);

        [$first, $second] = $this->starts();

        $this->assertSame(['', ''], array_slice($first, 1));
        $this->assertSame([$first[0], self::SETUP_TOKEN, 'session-1'], $second);
        $this->assertSame($accountId, Agent::query()->sole()->account_id);
        $this->assertSame([1, 1], [$this->allowedCount, TerminalChat::query()->whereKey($chat->id)->count()]);
        $this->assertStringNotContainsString(self::SETUP_TOKEN, (string) $this->session?->transcript());
    }

    public function test_a_program_that_does_not_start_on_the_new_account_goes_on_with_the_old_one(): void
    {
        $this->openTerminal();

        $ownId = Agent::query()->sole()->account_id;

        File::put("{$this->machine->world->home}/refuses", '');

        $this->chooseAccount();
        $this->waitUntil(fn (): bool => count($this->starts()) >= 3);

        $third = $this->starts()[2];

        $this->assertSame(['', 'session-1'], array_slice($third, 1));
        $this->assertSame($ownId, Agent::query()->sole()->account_id);
        $this->assertSame(1, $this->allowedCount);
    }

    public function test_a_program_whose_login_is_refused_after_it_started_goes_back_to_the_old_account(): void
    {
        $this->openTerminal();

        $ownId = Agent::query()->sole()->account_id;

        File::put("{$this->machine->world->home}/refuses-later", '');

        $this->chooseAccount();
        $this->waitUntil(fn (): bool => count($this->starts()) >= 3);

        $this->assertSame(['', 'session-1'], array_slice($this->starts()[2], 1));
        $this->assertSame($ownId, Agent::query()->sole()->account_id);
    }

    /**
     * Chooses an account of the journal for the agent, once its terminal looks for work, and gives its id.
     */
    private function chooseAccount(): string
    {
        $this->waitUntil(fn (): bool => in_array('/hooks/journal/processes', $this->asked, true));

        $this->takeTurn();

        $accountId = $this->claudeAccount('Work');
        $data = SwitchAgentAccountData::new('sonnet', 'high');

        $this->dispatch(new SwitchAgentAccountCommand(Agent::query()->sole()->id, $accountId, $data));

        return $accountId;
    }

    /**
     * The driver of the open terminal reports a turn that is over, as its hooks do.
     */
    private function takeTurn(): void
    {
        $runId = TerminalChat::query()->sole()->driver_run_id;
        $prompt = new HookCall('UserPromptSubmit', ['permission_mode' => 'default'], ToolType::Other);

        $this->dispatch(new ReceiveHookCallCommand($runId, $prompt));
        $this->dispatch(new ReceiveHookCallCommand($runId, new HookCall('Stop', [], ToolType::Other)));
    }

    /**
     * Goes on with a closed chat of the folder in a terminal, until its driver runs.
     */
    private function openTerminal(): TerminalChat
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->withToken($key)->postJson('/terminal/sessions', [
            'command' => 'claude',
            'name' => 'Grace',
            'model' => 'haiku',
            'effort' => 'low',
            'token_digest' => DriverRun::hashOf(self::TOKEN),
            'start' => 'a1b2c3',
        ])->assertOk();

        $this->withToken(self::TOKEN)->post(route('terminals.end'))->assertNoContent();
        $this->flushHeaders();

        $chat = TerminalChat::query()->sole();

        $this->server = new JournalServer($this->respondTo(...));
        $this->machine = new JournalCommandMachine($this->server, ['chat', $chat->inbox_id]);

        $this->machine->link($key)->noteLinks();
        $this->machine->world->addExecutable('claude', self::DRIVER);

        $this->server->start();

        $environment = [...$this->machine->environment(), 'JOURNAL_CLIENT_RENEWED' => '1'];
        $this->session = new TerminalSession($this->machine->command(), $environment);

        $this->waitUntil(fn (): bool => $this->starts() !== []);

        return $chat;
    }

    /**
     * Answers the terminal and lets its owner allow it, until the condition holds.
     *
     * @param  Closure(): bool  $condition
     * @return void
     */
    private function waitUntil(Closure $condition): void
    {
        $deadline = microtime(true) + self::WAIT_SECONDS;

        while (! $condition()) {
            $this->assertLessThan($deadline, microtime(true), $this->report());

            $this->server->awaitRequests();
            $this->allowWaitingTerminal();

            $this->session?->screen();
        }
    }

    /**
     * The owner allows the terminal that waits, as in the chat.
     */
    private function allowWaitingTerminal(): void
    {
        foreach (TerminalChat::query()->waitingToContinue()->get() as $chat) {
            $data = AllowTerminalChatContinuationData::new($chat->continue_code->get());

            $this->dispatch(new AllowTerminalChatContinuationCommand($chat->id, $data));

            $this->allowedCount++;
        }
    }

    /**
     * The launcher, the login and the session of each start of the driver.
     *
     * @return list<list<string>>
     */
    private function starts(): array
    {
        $file = "{$this->machine->world->home}/starts";

        if (! File::exists($file)) {
            return [];
        }

        return File::lines($file)
            ->filter()
            ->map(static fn (string $line): array => explode('|', $line))
            ->values()
            ->all();
    }

    /**
     * What the terminal showed and asked, for a test that waited in vain.
     */
    private function report(): string
    {
        $starts = array_map(static fn (array $start): string => implode('|', $start), $this->starts());

        return implode("\n", [...$this->asked, ...$starts, (string) $this->session?->transcript()]);
    }

    /**
     * The application's answer to a request of the terminal, with the headers a waiter reads.
     *
     * @param  RelayedRequest  $request
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function respondTo(RelayedRequest $request): array
    {
        $this->asked[] = (string) strtok($request->address, '?');

        $response = $this->withExceptionHandling()->call(
            $request->method,
            $request->address,
            $request->fields,
            server: $this->transformHeadersToServerVars($request->headers),
            content: $request->body,
        );

        $headers = array_filter(
            array_map(static fn (array $values): string => (string) $values[0], $response->headers->all()),
            static fn (string $name): bool => $name === 'content-type' || str_starts_with($name, 'journal-'),
            ARRAY_FILTER_USE_KEY,
        );

        return [
            'status' => $response->getStatusCode(),
            'headers' => $headers,
            'body' => (string) $response->getContent(),
        ];
    }
}
