<?php

declare(strict_types=1);

namespace Tests\Screens;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Options\None;
use App\Engine\Sessions\Models\DriverRun;
use Closure;
use Domain\Core\Agents\Models\Agent;
use Domain\Projects\Commands\UpdateProjectTransfer\UpdateProjectTransferCommand;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Data\TransferChangeData;
use Domain\Projects\Data\TransferPreviewData;
use Domain\Projects\Data\UpdateProjectTransferData;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Dto\ListedFolder;
use Domain\Projects\Enums\ProjectTransferStatus;
use Domain\Projects\Enums\TransferChangeType;
use Domain\Projects\Jobs\PreviewProjectTransfer;
use Domain\Projects\Jobs\SendFirstProjectTransfer;
use Domain\Projects\Jobs\SendProjectTransfer;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsTransfers;
use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Data\AllowTerminalChatContinuationData;
use Domain\Terminals\Files\MachineWindowFile;
use Domain\Terminals\Menus\TerminalChatsMenuReader;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\LinksFolders;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Screens\JournalWalk\JournalCommandMachine;
use Tests\Screens\JournalWalk\JournalCommandWorld;
use Tests\Screens\JournalWalk\JournalServer;
use Tests\Screens\JournalWalk\RelayedRequest;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\EngineTestCase;
use Tests\Support\ScreenWalk\PlainWalk;
use Tests\Support\ScreenWalk\ScreenReport;
use Tests\Support\ScreenWalk\ScreenTour;
use Tests\Support\ScreenWalk\TourWalk;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The journal command walked end to end on its real screens: the installed command runs in a real terminal, its requests
 * are answered by the real routes, and only the drivers it starts are mocks. Run with composer test:screens.
 */
#[WalkerTest]
#[TimeLimit(240, 'it walks every move of every screen a user of the journal command can reach')]
final class JournalCommandScreensTest extends EngineTestCase
{
    use LinksFolders;
    use SeedsTransfers;

    /**
     * What a shell writes when a script itself is broken.
     */
    private const string SHELL_FAULTS = '/: not found|syntax error|parameter not set|bad substitution|jq: error|permission denied/i';

    /**
     * The code the earlier chat was started with.
     */
    private const string START_CODE = 'a1b2c3';

    /**
     * The token of the earlier chat's driver.
     */
    private const string TOKEN = 'a-terminal-token';

    private JournalCommandMachine|null $machine = null;

    /**
     * @return iterable<string, array{JournalCommandWorld}>
     */
    public static function worlds(): iterable
    {
        foreach (JournalCommandWorld::cases() as $world) {
            yield $world->value => [$world];
        }
    }

    #[DataProvider('worlds')]
    public function test_every_move_of_every_screen_ends_well(JournalCommandWorld $world): void
    {
        $tour = new ScreenTour(fn (): JournalCommandMachine => $this->machineOf($world), $world->passingMove(...));

        $seen = [];

        foreach ($tour->walks() as $walk) {
            $this->assertKeepsPromises($walk);

            if ($world->is(JournalCommandWorld::ConnectedMachine)) {
                $this->assertSame(0, $walk->exitCode, $walk->report());
                array_push($seen, ...array_column($walk->visits, 'screen'));
            }
        }

        $this->assertSame([], $tour->map->untakenMoves());
        $this->assertSame([], array_diff($world->screens(), [...$tour->map->screens(), ...$seen]));

        ScreenReport::add('The journal command', $tour->map->screens(), $tour->map->takenCount());
    }

    public function test_a_plain_terminal_can_background_reopen_and_stop_the_machine(): void
    {
        $machine = $this->machineOf(JournalCommandWorld::ConnectedMachine);
        $walk = new PlainWalk($machine);

        try {
            $walk->waitFor('Journal Connect')->choose('Open')
                ->choose('Background')->choose('Background')
                ->choose('Stop')->choose('Stop');

            $this->assertSame(0, $walk->end());
            $this->assertStringContainsString('Agents stop', $walk->written());
        } finally {
            $walk->close();
        }
    }

    public function test_a_plain_terminal_writes_how_long_it_waits_and_leaves_the_failure_screen_with_enter(): void
    {
        $machine = $this->machineOf(JournalCommandWorld::UnansweredChat);
        $walk = new PlainWalk($machine->quickenClock());

        try {
            $walk->waitForLines('Needs you · ', 2);

            $this->passTheTimeToAnswer();

            $walk->answer(__('core.terminal_texts.menu.press_enter_back'));
            $walk->waitFor(__('terminals.terminal_texts.launcher.nothing_to_continue'));

            $this->assertSame(1, $walk->countOf(__('core.terminal_texts.menu.press_enter_back')));
        } finally {
            $walk->close();
        }
    }

    public function test_a_plain_terminal_asks_again_after_a_wrong_number(): void
    {
        $walk = new PlainWalk($this->machineOf(JournalCommandWorld::UnsentFiles));

        try {
            $walk->answer('> ', '99');
            $walk->waitFor(__('core.terminal_texts.menu.choose_number'));
            $walk->choose('Upload files');
            $walk->waitFor('Comparing files');

            $this->assertSame(2, $walk->countOf('1. Upload files'));
        } finally {
            $walk->close();
        }
    }

    public function test_a_plain_terminal_starts_a_chat_with_another_name_on_another_model(): void
    {
        $walk = new PlainWalk($this->machineOf(JournalCommandWorld::FirstChat));
        $name = __('terminals.menus.start.name').': ';

        try {
            $walk->choose($name)->answer($name, 'Ada at work');
            $walk->choose(__('terminals.menus.start.model').': ');
            $walk->waitFor(__('terminals.menus.choice.model.title'));
            $walk->answer('> ', '2');
            $walk->waitFor("{$name}Ada at work");
            $walk->answer('> ');

            $this->assertSame(0, $walk->end(), $walk->written());
        } finally {
            $walk->close();
        }

        $chat = TerminalChat::query()->firstOrFail();
        $agent = Agent::query()->forActorIds([$chat->agent_actor_id])->firstOrFail();
        $models = $this->app->make(AccountProviderRegistry::class)->all()[0]->models()->all();

        $this->assertSame('Ada at work', $chat->inbox->label);
        $this->assertSame($models[1], $agent->model);
    }

    public function test_a_plain_terminal_goes_on_with_an_earlier_chat(): void
    {
        $walk = new PlainWalk($this->machineOf(JournalCommandWorld::AllowedChat));
        $earlier = TerminalChat::query()->firstOrFail();

        try {
            $walk->choose(__('terminals.menus.start.chats').': ');
            $walk->waitFor(__('terminals.menus.chats.yours'));
            $walk->choose('Grace');
            $walk->waitFor('Needs you');

            $this->allowWaitingChat();

            $this->assertSame(0, $walk->end(), $walk->written());
        } finally {
            $walk->close();
        }

        $this->assertSame([$earlier->id], TerminalChat::query()->pluck('id')->all());
    }

    public function test_a_plain_terminal_sends_the_files_after_it_asked(): void
    {
        $walk = new PlainWalk($this->machineOf(JournalCommandWorld::UnsentFiles));

        try {
            $walk->choose('Upload files');
            $walk->waitFor('[x] README');
            $walk->choose(trans_choice('terminals.menus.transfer.move.send', 1));
            $walk->choose('Upload files');
            $walk->waitFor(__('terminals.menus.transfer.completed.title'));
        } finally {
            $walk->close();
        }

        $transfer = Project::query()->firstOrFail()->allTransfers()->sole();

        $this->assertTrue($transfer->status->isNot(ProjectTransferStatus::Failed));
    }

    /**
     * The walk ended by itself, without a fault of the shell and without a file left behind.
     */
    private function assertKeepsPromises(TourWalk $walk): void
    {
        $report = $walk->report();

        $this->assertNull($walk->problem, $report);
        $this->assertNotNull($walk->exitCode, $report);
        $this->assertSame([], $walk->outputLinesMatching(self::SHELL_FAULTS), $report);
        $this->assertSame([], $walk->leftovers, $report);
    }

    /**
     * A fresh machine of the world, with the journal as it was before the first walk.
     */
    private function machineOf(JournalCommandWorld $world): JournalCommandMachine
    {
        DB::statement($this->machine === null ? 'SAVEPOINT walk' : 'ROLLBACK TO SAVEPOINT walk');

        $this->travelBack();
        $this->withExceptionHandling();

        $server = new JournalServer($this->respondTo(...));
        $machine = new JournalCommandMachine($server, $world->arguments(), $this->meanwhileIn($world, $server));
        $key = $this->linkedKey($world);

        $this->machine = $machine;

        if ($world->isNotOneOf(JournalCommandWorld::NotLinked, JournalCommandWorld::ConnectedMachine)) {
            $machine->link($key);
        }

        match ($world) {
            JournalCommandWorld::ConnectedMachine => $machine->connectMachine(
                $this->domain(MachineWindowFile::class)->contents(),
            ),
            JournalCommandWorld::SeveralJournals => $machine->link($key, 'second.example'),
            JournalCommandWorld::AllowedChat, JournalCommandWorld::UnansweredChat => $this->startAndEndChat($key),
            JournalCommandWorld::BrokenChats => $this->breakChats(),
            JournalCommandWorld::LeftoverLogins => $machine->addOldLogin(),
            JournalCommandWorld::NewerClient => $this->runNewerClient($machine),
            JournalCommandWorld::AllowAgents => $machine->addDocker(),
            JournalCommandWorld::UnsentFiles => $machine->addProjectHistory('README', 'new'),
            JournalCommandWorld::RunningChat => $this->runChats($machine, $key, 'Grace'),
            JournalCommandWorld::RunningChats => $this->runChats($machine, $key, 'Grace', 'Ada'),
            JournalCommandWorld::EndedChat => $machine->endChats(),
            JournalCommandWorld::ResumableSession => $machine->addResumableSession(),
            default => $machine,
        };

        if ($world->isNotOneOf(JournalCommandWorld::NotLinked, JournalCommandWorld::UnknownFolder, JournalCommandWorld::ConnectedMachine)) {
            $machine->noteLinks();
        }

        if ($world->isNot(JournalCommandWorld::JournalDown)) {
            $server->start();
        }

        return $machine;
    }

    /**
     * Has the journal answer the list of the folder's chats with an error.
     */
    private function breakChats(): void
    {
        $this->app->bind(TerminalChatsMenuReader::class, static function (): never {
            throw new RuntimeException('The chats of the folder cannot be read.');
        });
    }

    /**
     * Lets the journal run a newer commit of the branch the machine's client was installed from.
     */
    private function runNewerClient(JournalCommandMachine $machine): JournalCommandMachine
    {
        // One folder for every walk of the world, as the journal reads its place once.
        $folder = sys_get_temp_dir().'/journal-updates-'.getmypid();

        config(['journal.updates.folder' => $folder]);

        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($folder));

        File::ensureDirectoryExists("{$folder}/reports");

        File::put("{$folder}/reports/status", "installed={$machine->addNewerCommit()}\n");

        return $machine;
    }

    /**
     * What happens in the journal while the user looks: a journal that was down answers again once the user saw it is,
     * sent files arrive once the terminal says so, and an owner allows the terminal that waits for it or does not answer.
     *
     * @param  JournalCommandWorld  $world
     * @param  JournalServer  $server
     * @return Closure(JournalCommandMachine): void
     */
    private function meanwhileIn(JournalCommandWorld $world, JournalServer $server): Closure
    {
        return function (JournalCommandMachine $machine) use ($world, $server): void {
            if ($world->is(
                JournalCommandWorld::JournalDown,
            ) && $machine->hasShown('journal-offline') && ! $server->isRunning()) {
                $server->start();
            }

            if ($world->is(JournalCommandWorld::UnsentFiles)) {
                $this->compareFiles();
            }

            if ($world->is(JournalCommandWorld::UnsentFiles) && $machine->hasReceived('moving')) {
                $this->writeSentFiles();
            }

            if ($world->is(JournalCommandWorld::AllowedChat) && $machine->hasShown('waiting-for-owner')) {
                $this->allowWaitingChat();
            }

            if ($world->is(JournalCommandWorld::UnansweredChat) && $machine->hasShown('waiting-for-owner')) {
                $this->passTheTimeToAnswer();
            }
        };
    }

    /**
     * The owner allows the chat's terminal, as on the project's page.
     */
    private function allowWaitingChat(): void
    {
        $chat = TerminalChat::query()->withStartCode(self::START_CODE)->firstOrFail();

        foreach ($chat->continue_code as $code) {
            $data = AllowTerminalChatContinuationData::new($code);

            $this->dispatch(new AllowTerminalChatContinuationCommand($chat->id, $data));
        }
    }

    /**
     * Lets the time to answer pass once the terminal waits for the owner of a chat.
     */
    private function passTheTimeToAnswer(): void
    {
        if (TerminalChat::query()->waitingToContinue()->exists()) {
            $this->travel(1)->hours();
        }
    }

    /**
     * The key of the project folder; a folder with files to send is linked to a project with a ready copy of its files.
     */
    private function linkedKey(JournalCommandWorld $world): string
    {
        $this->actor();

        if ($world->isNot(JournalCommandWorld::UnsentFiles)) {
            return $this->linkedFolderKey($this->actor());
        }

        Queue::fake([PreviewProjectTransfer::class, SendProjectTransfer::class, SendFirstProjectTransfer::class]);

        return $this->linkProject($this->readyProject());
    }

    /**
     * Compares the files of the transfer that waits for it, as the job does in the background.
     */
    private function compareFiles(): void
    {
        foreach (Project::query()->firstOrFail()->allTransfers() as $transfer) {
            if ($transfer->status->isNot(ProjectTransferStatus::Previewing)) {
                continue;
            }

            $change = TransferChangeData::from([
                'path' => 'README',
                'type' => TransferChangeType::Added,
                'bytes' => 3,
                'isTracked' => true,
            ]);

            $preview = TransferPreviewData::from(['sending' => [$change]]);
            $data = UpdateProjectTransferData::previewed(ListedFolder::empty(), $preview, None::create());

            $this->dispatch(new UpdateProjectTransferCommand($transfer->project_id, $transfer->id, $data));
        }
    }

    /**
     * Ends the work that writes the sent files in the project, as the job does in the background.
     */
    private function writeSentFiles(): void
    {
        $project = Project::query()->firstOrFail();

        foreach ($project->allTransfers() as $transfer) {
            if ($transfer->status->isNot(ProjectTransferStatus::Sending)) {
                continue;
            }

            $operationId = $transfer->operation_id->get();

            $this->dispatch(
                new UpdateStorageOperationCommand($project->id, $operationId, UpdateStorageOperationData::filled()),
            );
        }
    }

    /**
     * Starts a chat of each agent from the folder, whose drivers run on the machine.
     */
    private function runChats(JournalCommandMachine $machine, string $key, string ...$agents): void
    {
        foreach ($agents as $agent) {
            $this->startChat($key, $agent, "token-of-{$agent}", strtolower($agent));

            $machine->addRunningChat(strtolower($agent), "token-of-{$agent}", "Codex {$agent}");
        }
    }

    /**
     * Starts a chat from the folder and ends it, so it stands among the folder's earlier conversations.
     */
    private function startAndEndChat(string $key): void
    {
        $this->startChat($key, 'Grace', self::TOKEN, self::START_CODE);

        $this->withToken(self::TOKEN)->post(route('terminals.end'))->assertNoContent();
        $this->flushHeaders();
    }

    /**
     * Starts a chat of the agent from the folder, as the start screen's Start does.
     */
    private function startChat(string $key, string $agent, string $token, string $startCode): void
    {
        $chat = [
            'command' => 'codex',
            'name' => $agent,
            'model' => 'gpt-6-luna',
            'effort' => 'high',
            'token_digest' => DriverRun::hashOf($token),
            'start' => $startCode,
        ];

        $this->withToken($key)->postJson('/terminal/sessions', $chat)->assertOk();

        $this->flushHeaders();
    }

    /**
     * The file the command uploaded, as a request holds it.
     */
    private static function uploadOf(string $path): UploadedFile
    {
        return new UploadedFile($path, basename($path), test: true);
    }

    /**
     * The application's answer to a request the command made.
     *
     * @param  RelayedRequest  $request
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function respondTo(RelayedRequest $request): array
    {
        $server = $this->transformHeadersToServerVars($request->headers);
        $files = array_map(self::uploadOf(...), $request->files);

        $response = $this->call(
            $request->method,
            $request->address,
            $request->fields,
            [],
            $files,
            $server,
            $request->body,
        );

        $body = (string) $response->getContent();
        $screen = json_decode($body, true);

        if (isset($screen['sections'])) {
            $this->machine?->addScreen($screen);
        }

        return [
            'status' => $response->getStatusCode(),
            'headers' => ['Content-Type' => (string) $response->headers->get('Content-Type')],
            'body' => $body,
        ];
    }
}
