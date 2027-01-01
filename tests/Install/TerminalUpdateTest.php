<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Engine\Sessions\Models\DriverRun;
use Closure;
use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Commands\AskAboutTerminalUpdates\AskAboutTerminalUpdatesCommand;
use Domain\Terminals\Data\AllowTerminalChatContinuationData;
use Domain\Terminals\Data\TerminalUpdateData;
use Domain\Terminals\Files\TerminalBundle;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalUpdateLog;
use Domain\Terminals\Tests\Concerns\LinksFolders;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Screens\JournalWalk\JournalCommandMachine;
use Tests\Screens\JournalWalk\JournalServer;
use Tests\Screens\JournalWalk\RelayedRequest;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Terminal\TerminalSession;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A terminal that stays open while the journal gets newer files, from the first request to the newer files beside the
 * same driver:
 * the installed command in a real terminal, answered by the real routes, with only the driver a stand-in.
 */
#[TestSubject(TerminalUpdateLog::class)]
#[TimeLimit(90, 'it waits for a terminal that fetches files and goes on with them')]
final class TerminalUpdateTest extends EngineTestCase
{
    use LinksFolders;

    private const string TOKEN = 'a-terminal-token';

    private const string START_CODE = 'a1b2c3';

    /**
     * The seconds the terminal has to come where a test waits for it.
     */
    private const float WAIT_SECONDS = 40.0;

    /**
     * How long a screen stays the same once it is drawn.
     */
    private const int SETTLED_MICROSECONDS = 300_000;

    /**
     * A driver that notes its client and the folder of its display, and runs until something ends it.
     */
    private const string DRIVER = <<<'SHELL'
        #!/bin/sh
        [ "$1" != app-server ] || exit 0
        printf '%s\n' "${JOURNAL_DISPLAY_FOLDER:-}" > "$HOME/display"
        printf '%s\n' "$$" > "$HOME/driver"
        printf '%s\n' "$JOURNAL_BUNDLE" >> "$HOME/starts"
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
    protected function tearDown(): void
    {
        $this->session?->close();
        $this->machine->dispose();

        parent::tearDown();
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_a_terminal_of_a_user_who_chose_always_takes_the_newer_files_beside_the_same_driver(
        bool $hasDisplay,
    ): void {
        $chat = $this->chatWithOlderClient($hasDisplay);

        $this->chooseAlwaysFor($this->server->origin());
        $this->openTerminal();

        $run = $chat->fresh()->driver_run_id;
        $driver = trim(File::get("{$this->machine->world->home}/driver"));

        $this->waitUntil(fn (): bool => $this->isUpToDate($run));

        $digest = $this->app->make(TerminalBundle::class)->digest();

        $this->assertSame("{$digest}\n", File::get("{$this->journalFolder()}/current"));
        $this->assertSame([$this->installedClient()], $this->starts());
        $this->assertTrue(Process::run(['sh', '-c', 'kill -0 "$0"', $driver])->successful());
        $this->assertSame($run, $chat->fresh()->driver_run_id);
        $this->assertCount(1, array_keys($this->asked, '/hooks/journal/client-files', true));
        $this->assertSame(1, $this->allowedCount);
        $this->assertStringNotContainsString(self::TOKEN, File::get("{$this->journalFolder()}/current"));
    }

    public function test_a_terminal_whose_display_changed_goes_on_with_the_newer_lines(): void
    {
        $this->chatWithOlderClient(changedFile: 'lib/terminal-display.sh');

        $this->chooseAlwaysFor($this->server->origin());
        $this->openTerminal();

        $display = trim(File::get("{$this->machine->world->home}/display"));
        $fetched = "{$this->journalFolder()}/{$this->app->make(TerminalBundle::class)->digest()}";

        $this->waitUntil(static fn (): bool => File::get("{$display}/client") === "{$fetched}\n");

        $this->assertSame([$this->installedClient()], $this->starts());
        $this->assertSame(1, $this->allowedCount);
    }

    public function test_the_yes_for_another_address_fetches_nothing_and_the_terminal_goes_on(): void
    {
        $chat = $this->chatWithOlderClient();

        $this->chooseAlwaysFor('http://127.0.0.1:1');
        $this->openTerminal();

        $this->waitUntil(fn (): bool => $this->app->make(TerminalUpdateLog::class)
            ->stateOf($chat->fresh()->driver_run_id)
            ->isDefined());

        $state = $this->app->make(TerminalUpdateLog::class)->stateOf($chat->fresh()->driver_run_id)->get();

        $this->assertTrue($state->needsUpdate);
        $this->assertFalse($state->updatesByItself());
        $this->assertCount(1, $this->starts());
        $this->assertNotContains('/hooks/journal/client-files', $this->asked);
    }

    public function test_the_button_in_the_chat_puts_the_question_over_the_running_driver_and_keeps_the_yes(): void
    {
        $chat = $this->chatWithOlderClient();
        $log = $this->app->make(TerminalUpdateLog::class);

        // The question comes with the answer to the next sign.
        $waiter = $this->installedClient().'/wait-for-work.sh';
        File::put($waiter, str_replace('SIGN_SECONDS=30', 'SIGN_SECONDS=1', File::get($waiter)));

        $this->openTerminal();

        $this->waitUntil(fn (): bool => $log->stateOf($chat->fresh()->driver_run_id)->isDefined());

        $this->dispatch(new AskAboutTerminalUpdatesCommand($chat->id));

        $this->waitUntil(fn (): bool => $this->hasSettledOn(__('terminals.menus.renew_client.prompt')));

        $this->session?->press('down');

        $this->waitUntil(fn (): bool => $this->hasSettledOn('› '.__('terminals.menus.renew_client.update')));

        $this->session?->press('down');

        $this->waitUntil(fn (): bool => $this->hasSettledOn('› '.__('terminals.menus.renew_client.always')));
        $this->session?->press('enter');

        $yes = "{$this->journalFolder()}/always";

        $this->waitUntil(static fn (): bool => File::exists($yes));

        $this->assertSame("{$this->server->origin()}\n", File::get($yes));

        $this->waitUntil(fn (): bool => $this->isUpToDate($chat->fresh()->driver_run_id));

        $this->assertCount(1, $this->starts());
    }

    /**
     * Whether the last sign of the run's terminal named the files the journal has.
     */
    private function isUpToDate(string $runId): bool
    {
        return $this->app->make(TerminalUpdateLog::class)->stateOf($runId)
            ->filter(static fn (TerminalUpdateData $state): bool => ! $state->needsUpdate)
            ->isDefined();
    }

    /**
     * Whether the terminal shows the text and draws nothing more, so it reads the keys.
     */
    private function hasSettledOn(string $text): bool
    {
        $shown = $this->session?->screen()->text() ?? '';

        usleep(self::SETTLED_MICROSECONDS);

        return str_contains($shown, $text) && $this->session?->screen()->text() === $shown;
    }

    /**
     * A closed chat on a machine whose client is older than the journal in one file.
     */
    private function chatWithOlderClient(
        bool $hasDisplay = true,
        string $changedFile = 'run-with-waiter.sh',
    ): TerminalChat {
        $key = $this->linkedFolderKey($this->actor());
        $chat = $this->closedChat($key);

        $this->server = new JournalServer($this->respondTo(...));
        $this->machine = new JournalCommandMachine($this->server, ['chat', $chat->inbox_id]);

        $this->machine->link($key)->noteLinks();
        $this->machine->world->addExecutable('codex', self::DRIVER);

        if (! $hasDisplay) {
            File::ensureDirectoryExists("{$this->machine->world->home}/.config/journal");
            File::put("{$this->machine->world->home}/.config/journal/switch-key", "off\n");
        }

        File::append("{$this->installedClient()}/{$changedFile}", "OLDER=yes\n");

        return $chat;
    }

    /**
     * Keeps on the machine that its user chose Always for the address.
     */
    private function chooseAlwaysFor(string $address): void
    {
        File::ensureDirectoryExists($this->journalFolder());
        File::put("{$this->journalFolder()}/always", "{$address}\n");
    }

    /**
     * Goes on with the chat in a terminal, until its driver runs.
     */
    private function openTerminal(): void
    {
        $this->server->start();

        // The command takes the newest files at its own start as well, which is another test.
        $environment = [...$this->machine->environment(), 'JOURNAL_CLIENT_RENEWED' => '1'];
        $this->session = new TerminalSession($this->machine->command(), $environment);

        $this->waitUntil(fn (): bool => count($this->starts()) >= 1);
    }

    /**
     * A chat of the folder whose terminal was closed.
     */
    private function closedChat(string $key): TerminalChat
    {
        $this->withToken($key)->postJson('/terminal/sessions', [
            'command' => 'codex',
            'name' => 'Grace',
            'model' => 'gpt-6-luna',
            'effort' => 'high',
            'token_digest' => DriverRun::hashOf(self::TOKEN),
            'start' => self::START_CODE,
        ])->assertOk();

        $this->withToken(self::TOKEN)->post(route('terminals.end'))->assertNoContent();
        $this->flushHeaders();

        return TerminalChat::query()->withStartCode(self::START_CODE)->firstOrFail();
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

            $this->server->respond();
            $this->allowWaitingTerminal();

            $this->session?->screen();

            usleep(20_000);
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
     * The folders of the client each start of the driver ran with.
     *
     * @return list<string>
     */
    private function starts(): array
    {
        $file = "{$this->machine->world->home}/starts";

        if (File::exists($file)) {
            return File::lines($file)->filter()->values()->all();
        }

        return [];
    }

    /**
     * The folder of the clients on the machine.
     */
    private function clients(): string
    {
        return "{$this->machine->world->home}/.local/share/journal";
    }

    /**
     * The client the installer put on the machine.
     */
    private function installedClient(): string
    {
        return $this->clients().'/'.JournalCommandMachine::COMMIT;
    }

    /**
     * The folder of the files this journal sent.
     */
    private function journalFolder(): string
    {
        return $this->clients().'/journals/'.preg_replace('/[^A-Za-z0-9]/', '-', $this->server->origin());
    }

    /**
     * What the terminal showed and asked, for a test that waited in vain.
     */
    private function report(): string
    {
        return implode("\n", [...$this->asked, ...$this->starts(), (string) $this->session?->transcript()]);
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
