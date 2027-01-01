<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Http;

use App\Drivers\Contracts\TerminalProcessReports;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Data\MachineCapacityData;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Models\User;
use Closure;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Plugins\Commands\CancelPluginCheck\CancelPluginCheckCommand;
use Domain\Plugins\Commands\StartPluginCheck\StartPluginCheckCommand;
use Domain\Plugins\Commands\SwitchPluginOff\SwitchPluginOffCommand;
use Domain\Plugins\Data\CheckCoverageData;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Enums\CheckWaitReason;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Jobs\LookForCopy;
use Domain\Plugins\Jobs\RecoverPluginCheckRuns;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\PluginToolRunner;
use Domain\Plugins\Support\ReceivedFileDisk;
use Domain\Plugins\Support\SnapshotVolume;
use Domain\Plugins\Tests\Support\ScansWithImage;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Commands\LinkProjectFolder\LinkProjectFolderCommand;
use Domain\Projects\Data\LinkProjectFolderData;
use Domain\Projects\Models\Project;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Enums\WaiterHeader;
use Domain\Terminals\Http\Extensions\TerminalFolderShell;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Laravel\Mcp\Response;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\AssertableJournal;

/**
 * A check of a linked folder from its start to its end: the terminal on the machine runs the real scripts on a real
 * repository, and the journal unpacks what they send.
 */
#[TestSubject(TerminalFolderShell::class)]
final class TerminalFolderShellTest extends EngineTestCase
{
    use DispatchesLocalAgents;
    use ScansWithImage;
    use SeedsImportedReleases;

    /**
     * Keeps what the script sends, its login and its address, in folder of curl.
     */
    private const string CURL = <<<'SH'
        #!/bin/sh
        cat > "$SENT/login"
        while [ "$#" -gt 1 ]; do
            [ "$1" != --upload-file ] || cp "$2" "$SENT/body"
            shift
        done
        printf '%s' "$1" > "$SENT/address"
        SH;

    /**
     * A tool that reads the copy of the agent that calls it.
     */
    private const array LOOK = [
        'id' => 'look',
        'title' => 'Look',
        'description' => 'Looks at the copy.',
        'input' => [
            'type' => 'object',
            'properties' => [],
        ],
        'runs' => 'now',
        'command' => ['sh', 'tools/look.sh', '{copy}'],
    ];

    private User $owner;

    private TerminalChat $chat;

    private string $folder;

    private string $pluginId;

    private string $choiceId;

    /**
     * The snapshots the checker was given.
     *
     * @var list<CheckoutSnapshot>
     */
    private array $snapshots = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->useImportFolders();

        config(['plugins.received_folder' => "{$this->importsRoot}/received"]);

        foreach (['bin', 'sent', 'temporary', "machine/it's here/src"] as $folder) {
            File::ensureDirectoryExists("{$this->importsRoot}/{$folder}");
        }

        $this->folder = (string) realpath("{$this->importsRoot}/machine/it's here");

        $this->makeRepository();

        $run = $this->startedChat();

        $this->chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $this->owner = $this->journalOwner();

        $this->linkFolder();

        $this->useReports();

        $permissions = ['project.read', 'checks.run', 'checks.run-image', 'tools.run'];

        $release = $this->approvedImport($this->owner, '1.0.0', $permissions, [
            'manifestVersion' => 2,
            'checker' => self::SCANNER_CHECKER,
            'tools' => [self::LOOK],
        ]);

        $this->pluginId = $release->pluginId;

        $choice = $this->switchedOnIn($this->owner, $release, $this->chat->project_id, new None());

        $this->choiceId = $choice->id;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->forgetImportedReleases();

        parent::tearDown();
    }

    public function test_a_check_reads_the_files_of_the_linked_folder_and_leaves_nothing_on_the_machine(): void
    {
        $before = $this->stateOfFolder();
        $run = $this->startRun();

        $this->assertSame([CheckRunState::Queued, CheckWaitReason::Files], [$run->state, $run->waits_for->get()]);

        $start = $this->takenStarts()[0];

        $this->assertNull($this->copyPercentageOf($run));

        $printed = $this->runOnMachine($start['command']);

        $this->app->make(TerminalProcessReports::class)->keepOutput($start['process'], $printed);

        $this->assertSame(80, $this->copyPercentageOf($run));
        $this->assertSame([], File::allFiles("{$this->importsRoot}/temporary", true));
        $this->assertSame([], File::directories("{$this->importsRoot}/temporary"));
        $this->assertSame($before, $this->stateOfFolder());

        $this->sendWhatCurlGot();

        $ended = $this->storedRun($run->id);
        $snapshot = $this->snapshots[0];

        $this->assertSame([CheckRunState::Passed, null], [$ended->state, $ended->reason]);

        $this->assertEqualsCanonicalizing(
            ['.gitignore', 'src/edited.php', 'src/new.php'],
            array_keys($snapshot->files),
        );

        $this->assertSame(hash('sha256', 'two'), $snapshot->files['src/edited.php']);
        $this->assertContains(' M src/edited.php', $snapshot->changes);
        $this->assertSame('private', $snapshot->denied['CLAUDE.local.md']);
        $this->assertFalse($this->app->make(ReceivedFileDisk::class)->has($run->id));
        $this->assertStringEqualsFile("{$this->importsRoot}/copy/src/edited.php", 'two');
    }

    public function test_a_check_waits_for_a_machine_and_asks_it_once_when_one_connects(): void
    {
        $this->dispatch(new DisconnectTerminalChatCommand($this->chat->id));

        $run = $this->startRun();

        $this->assertSame([CheckRunState::Queued, CheckWaitReason::Machine], [$run->state, $run->waits_for->get()]);

        $this->connect();

        $this->app->call([new RecoverPluginCheckRuns(), 'handle']);
        $this->app->call([new RecoverPluginCheckRuns(), 'handle']);

        $this->assertSame(CheckWaitReason::Files, $this->storedRun($run->id)->waits_for->get());
        $this->assertCount(1, $this->takenStarts());

    }

    public function test_a_run_without_a_terminal_window_does_not_take_a_linked_folder_check(): void
    {
        $this->dispatchedBy($this->chat);

        $this->dispatch(new DisconnectTerminalChatCommand($this->chat->id));

        $run = $this->startRun();

        $this->assertSame(CheckWaitReason::Machine, $run->waits_for->get());
    }

    public function test_no_second_copy_starts_beside_a_running_one_and_one_that_hangs_is_stopped_first(): void
    {
        $this->startRun();

        $first = $this->takenStarts()[0]['process'];
        $other = $this->startRun();

        $this->assertSame([CheckRunState::Queued, CheckWaitReason::Files], [$other->state, $other->waits_for->get()]);

        $this->travel(6)->minutes();

        $this->assertSame([[], []], $this->workOfNextRound($first));

        $this->travel(5)->minutes();

        $this->assertSame([[], [$first]], $this->workOfNextRound($first));
        $this->assertSame([], $this->workOfNextRound($first)[0]);

        $this->endWithoutFiles($first);

        [$starts, $stops] = $this->workOfNextRound('');

        $this->assertCount(1, $starts);
        $this->assertNotSame($first, $starts[0]);
        $this->assertSame([], $stops);
    }

    public function test_the_copy_of_a_cancelled_check_is_stopped_before_the_next_check_copies(): void
    {
        $run = $this->startRun();
        $first = $this->takenStarts()[0]['process'];

        $this->takeWork($first);
        $this->asActor($this->owner, fn () => $this->dispatch(new CancelPluginCheckCommand($this->pluginId, $run->id)));
        $this->startRun();

        $work = $this->takeWork($first);

        $this->assertSame([[], [$first]], [$work['starts'], $work['stops']]);

        $this->endWithoutFiles($first);

        $this->assertCount(1, $this->workOfNextRound('')[0]);
    }

    public function test_a_copy_that_failed_is_tried_again_after_a_while(): void
    {
        $this->startRun();
        $this->endWithoutFiles($this->takenStarts()[0]['process']);

        $this->travel(2)->minutes();
        $this->assertSame([[], []], $this->workOfNextRound(''));

        $this->travel(4)->minutes();
        $this->assertCount(1, $this->workOfNextRound('')[0]);
    }

    public function test_a_waiting_check_asks_no_machine_once_the_plugin_is_switched_off(): void
    {
        $this->dispatch(new DisconnectTerminalChatCommand($this->chat->id));

        $run = $this->startRun();

        $this->asActor($this->owner, fn () => $this->dispatch(
            new SwitchPluginOffCommand($this->pluginId, $this->chat->project_id, $run->grant_revision),
        ));

        $this->connect();

        $this->app->call([new RecoverPluginCheckRuns(), 'handle']);

        $this->assertSame(CheckRunState::Cancelled, $this->storedRun($run->id)->state);

        $this->withToken('a-terminal-token')->post(route('terminals.processes'))->assertNoContent();
    }

    public function test_a_folder_without_git_ends_the_check_with_that_reason(): void
    {
        File::deleteDirectory("{$this->folder}/.git");

        $run = $this->startRun();

        $this->runOnMachine($this->takenStarts()[0]['command']);

        $this->sendWhatCurlGot();

        $ended = $this->storedRun($run->id);

        $this->assertSame([CheckRunState::Failed, 'unsupported-source'], [$ended->state, $ended->reason]);
    }

    public function test_a_tool_reads_the_copy_a_machine_sends_and_its_answer_reaches_the_agent(): void
    {
        $this->scanOnce();

        $this->journal->dispatched([
            fn () => $this->callLook(),
            fn () => $this->runOnMachine($this->takenStarts()[0]['command']),
            fn () => $this->sendWhatCurlGot(),
        ], $this->assertToldOnce('clean'));
    }

    public function test_an_agent_whose_machine_never_starts_the_copy_is_told_so(): void
    {
        $this->scanOnce();

        Queue::fake([LookForCopy::class]);

        $this->callLook();

        $look = Queue::pushed(LookForCopy::class)->sole();

        $this->travel(40)->seconds();

        $this->journal->dispatched(
            [fn () => $this->app->call([$look, 'handle'])],
            $this->assertToldOnce(__('plugins.prompts.copy.not_started')),
        );
    }

    /**
     * Has the owner's check read the whole folder, which the copy of a tool is laid over.
     */
    private function scanOnce(): void
    {
        $this->startRun(RunReach::Project);
        $this->runOnMachine($this->takenStarts()[0]['command']);
        $this->sendWhatCurlGot();
    }

    /**
     * The agent of the chat, which works in the folder, calls the tool that reads its copy.
     */
    #[WritesRecords('the folder a driver reports with its first hook')]
    private function callLook(): void
    {
        $run = $this->chat->driverRun->forceFill(['working_folder' => $this->folder]);

        $this->seedAsCommand(static fn (): bool => $run->save());

        $choice = Plugin::query()->findOrFail($this->pluginId)->getProjectPlugin($this->choiceId);
        $runner = $this->app->make(PluginToolRunner::class);

        $given = $this->asActor(
            $this->chat->agent_actor_id,
            static fn (): Response => $runner->run($choice, $choice->tools()[0], []),
        );

        $this->assertSame(__('plugins.mcp.declared_tool.sending'), (string) $given->content());
    }

    /**
     * Asserts that the agent of the chat was given this, once.
     *
     * @param  string  $text
     * @return Closure(AssertableJournal): void
     */
    private function assertToldOnce(string $text): Closure
    {
        $agentId = $this->chat->agent_actor_id;

        return static function (AssertableJournal $journal) use ($agentId, $text): void {
            $journal->assertRaised(
                AgentNoticeHeld::class,
                static fn (AgentNoticeHeld $notice): bool => $notice->actorId === $agentId && $notice->text === $text,
                times: 1,
            );
        };
    }

    /**
     * A repository with a changed, a new, an ignored and a private file, and a link that leads out of it.
     */
    private function makeRepository(): void
    {
        File::put("{$this->importsRoot}/machine/outside.php", 'outside');
        File::put("{$this->folder}/.gitignore", "ignored.php\n");
        File::put("{$this->folder}/src/edited.php", 'one');

        Process::path($this->folder)->run([
            'sh',
            '-c',
            'git init -q -b main && git add -A'
                .' && git -c user.name=t -c user.email=t@t commit -qm one',
        ])->throw();

        File::put("{$this->folder}/src/edited.php", 'two');
        File::put("{$this->folder}/src/new.php", 'new');
        File::put("{$this->folder}/ignored.php", 'ignored');
        File::put("{$this->folder}/CLAUDE.local.md", 'secret');

        File::link("{$this->importsRoot}/machine/outside.php", "{$this->folder}/link.php");
    }

    /**
     * Links the project of the chat to the repository.
     */
    private function linkFolder(): void
    {
        $this->dispatch(new CreateProjectLinkCommand($this->chat->project_id));

        $project = Project::query()->findOrFail($this->chat->project_id);
        $code = $project->findLink()->get()->oneTimeCode()->get();
        $data = LinkProjectFolderData::new(code: $code, machine: 'laptop', folder: $this->folder);

        $this->dispatch(new LinkProjectFolderCommand($project->id, $data));
    }

    /**
     * Fakes the containers: the one that unpacks runs the real script and its copy is kept, the scanner reports that it
     * passed.
     */
    private function useReports(): void
    {
        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('run')->willReturnCallback($this->resultOf(...));

        $this->app->instance(ShortLivedContainerRunner::class, $containers);
        $docker = $this->createStub(DockerService::class);
        $docker->method('inspectVolume')->willReturn(new None());
        $docker->method('machineCapacity')->willReturn(MachineCapacityData::from([
            'NCPU' => 8,
            'MemTotal' => 8_000_000_000,
        ]));

        $this->app->instance(DockerService::class, $docker);
    }

    /**
     * How the container ended.
     */
    private function resultOf(ShortLivedContainer $container): ContainerResult
    {
        if (($container->start->command[0] ?? '') === 'sh') {
            return new ContainerResult(new Some(0), 'clean');
        }

        if ($container->start->image === self::SCANNER) {
            return self::printedResult(new CheckReport(CheckRunState::Passed, [], CheckCoverageData::from([])));
        }

        // The one that gives a volume to the user of the plugin's containers unpacks nothing.
        if ($container->start->image === SnapshotVolume::IMAGE) {
            return new ContainerResult(new Some(0), '');
        }

        $unpacked = $this->unpacked();

        $this->snapshots[] = CheckoutSnapshot::fromPrinted('copy', $unpacked->output);

        return $unpacked;
    }

    /**
     * What the container prints that unpacks the one archive that was sent.
     */
    private function unpacked(): ContainerResult
    {
        $archive = File::glob("{$this->importsRoot}/received/*/".ReceivedFileDisk::ARCHIVE)[0];

        $result = Process::env([
            'ARCHIVE' => $archive,
            'TARGET' => "{$this->importsRoot}/copy",
        ])
            ->run(['sh', base_path('domain/Plugins/resources/received/unpack.sh')]);

        return new ContainerResult(new Some((int) $result->exitCode()), $result->output());
    }

    /**
     * The terminal of the chat is connected from now on.
     */
    #[WritesRecords('a connection only a terminal that signs its requests keeps')]
    private function connect(): void
    {
        $this->chat->refresh()->forceFill([
            'is_connected' => true,
            'connected_until' => now()->addMinutes(5),
        ]);

        $this->seedAsCommand(fn (): bool => $this->chat->save());
    }

    /**
     * The run of a check the owner starts, as it is once its job ran.
     */
    private function startRun(RunReach $reach = RunReach::Changes): PluginCheckRun
    {
        $run = $this->asActor($this->owner, fn () => $this->dispatch(
            new StartPluginCheckCommand($this->pluginId, $this->chat->project_id, $reach),
        ));

        return $this->storedRun($run->id);
    }

    /**
     * The check run as it is now.
     */
    private function storedRun(string $runId): PluginCheckRun
    {
        return Plugin::query()->findOrFail($this->pluginId)->checkRuns()->findOrFail($runId);
    }

    /**
     * The commands the terminal takes to run.
     *
     * @return list<array{process: string, command: string, key: string}>
     */
    private function takenStarts(): array
    {
        $response = $this->withToken('a-terminal-token')->post(route('terminals.processes'));

        $this->flushHeaders();

        return $response->json('starts') ?? [];
    }

    /**
     * The processes the terminal is to start and to stop after the round that looks at waiting checks, while the
     * process lives there; none for an empty id.
     *
     * @param  string  $livingProcess
     * @return array{list<string>, list<string>}
     */
    private function workOfNextRound(string $livingProcess): array
    {
        $this->connect();

        $this->takeWork($livingProcess);

        $this->app->call([new RecoverPluginCheckRuns(), 'handle']);

        $work = $this->takeWork($livingProcess);

        return [array_column($work['starts'] ?? [], 'process'), $work['stops'] ?? []];
    }

    /**
     * What the terminal gets to do when it says the process lives there.
     *
     * @param  string  $livingProcess
     * @return array<string, mixed>
     */
    private function takeWork(string $livingProcess): array
    {
        $response = $this->withToken('a-terminal-token')
            ->withHeader(WaiterHeader::LiveProcesses->value, "ids={$livingProcess}")
            ->post(route('terminals.processes'));

        $this->flushHeaders();

        return (array) json_decode((string) $response->getContent(), true);
    }

    /**
     * The terminal reports that the process ended without sending anything.
     */
    private function endWithoutFiles(string $processId): void
    {
        $segments = $this->app->make(ShellSegmentCache::class);

        $segments->start($processId, now()->getTimestamp());

        $segments->stop($processId, now()->getTimestamp(), 1);
    }

    /**
     * Runs the command as the terminal on the machine does, with a curl that keeps what is sent.
     */
    private function runOnMachine(string $command): string
    {
        File::put("{$this->importsRoot}/bin/curl", self::CURL);
        File::chmod("{$this->importsRoot}/bin/curl", 0755);
        File::put("{$this->importsRoot}/origin", "https://journal.test\n");

        return Process::env([
            'PATH' => "{$this->importsRoot}/bin:".getenv('PATH'),
            'TMPDIR' => "{$this->importsRoot}/temporary",
            'JOURNAL_ORIGIN_FILE' => "{$this->importsRoot}/origin",
            'SENT' => "{$this->importsRoot}/sent",
        ])->run(['sh', '-c', $command])->throw()->output();
    }

    /**
     * How much of the folder was copied, as the page of the run shows it.
     */
    private function copyPercentageOf(PluginCheckRun $run): int|null
    {
        $page = $this->actingAs($this->owner)->get(route('plugins.checks.show', [$run->plugin_id, $run->id]));

        return $page->assertOk()->inertiaProps('run.copyPercentage');
    }

    /**
     * Sends the journal what the script gave to curl, with the login it gave.
     */
    private function sendWhatCurlGot(): void
    {
        $sent = "{$this->importsRoot}/sent";
        $address = File::get("{$sent}/address");

        preg_match('/^user = "([^:]+):([^"]+)"$/m', File::get("{$sent}/login"), $login);

        $this->assertStringStartsWith('https://journal.test/plugins/', $address);

        $this->call('POST', str_replace('https://journal.test', '', $address), server: [
            'PHP_AUTH_USER' => $login[1],
            'PHP_AUTH_PW' => $login[2],
            'CONTENT_TYPE' => 'application/octet-stream',
        ], content: File::get(
            "{$sent}/body",
        ))->assertNoContent();
    }

    /**
     * Every file of the folder with its bytes and when it was written, those of Git too.
     *
     * @return array<string, string>
     */
    private function stateOfFolder(): array
    {
        $state = [];

        foreach (File::allFiles($this->folder, true) as $file) {
            $state[$file->getPathname()] = $file->getMTime().' '.hash_file('sha256', $file->getPathname());
        }

        return $state;
    }
}
