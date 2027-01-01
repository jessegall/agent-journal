<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Drivers\Data\TerminalProcessStartData;
use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Contracts\ShellSegmentWriter;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use Domain\Machines\Contracts\FolderConnections;
use Domain\Machines\Contracts\SealedProgramSource;
use Domain\Machines\Dto\SealedProgram;
use Domain\Machines\Enums\ProgramSystem;
use Domain\Machines\Events\MachineProgramEvent;
use Domain\Projects\Contracts\LinkedFolderReader;
use Domain\Projects\Dto\LinkedFolder;
use Domain\Projects\Dto\ProjectAnswer;
use Domain\Projects\Dto\ProjectQuestion;
use Domain\Projects\Enums\LinkedFolderState;
use Domain\Projects\Enums\ProjectReadRefusal;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Cache\Repository;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Override;

/**
 * Reads a linked folder through a terminal that is connected on its machine: the terminal starts the sealed program of
 * the journal in the mode that only reads that folder.
 */
final readonly class TerminalFolderReader implements LinkedFolderReader
{
    /**
     * The parts of the script, in their order.
     */
    private const array SCRIPTS = [
        'resources/terminal/lib/signed-request.sh',
        'domain/Terminals/resources/linked-files/read.sh',
    ];

    private const int KEY_LENGTH = 64;

    /**
     * How long a start counts as under way.
     */
    private const int START_SECONDS = 120;

    /**
     * How long the machine has to fetch the program, and then its key.
     */
    private const int FETCH_MINUTES = 10;

    /**
     * How many refusals in a row of the service of the connections count as that service being down.
     */
    private const int REFUSALS_UNTIL_UNREACHABLE = 2;

    /**
     * How long a refusal of that service counts towards the next one.
     */
    private const int REFUSAL_MINUTES = 10;

    public function __construct(
        private FolderConnections $connections,
        private SealedProgramSource $programs,
        private ShellSegmentWriter $segments,
        private ShellSegmentReader $startedSegments,
        private TerminalProcessQueue $processes,
        private AccountProviderRegistry $providers,
        private Repository $cache,
        private StringEncrypter $encrypter,
        private Filesystem $files,
        private UrlGenerator $urls,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ask(LinkedFolder $folder, ProjectQuestion $question): Option
    {
        $process = $this->processOf($folder);
        $version = $process->flatMap($this->versionOf(...));
        $program = $this->programs->sealed();

        if ($this->needsNewProgram($process, $version, $program)) {
            return new None();
        }

        $version = $version->orElse($program->map(static fn (SealedProgram $offered): string => $offered->version));
        $connection = self::connectionOf($folder, $version);
        $body = $question->body();
        $mayNeedRelease = $program->isEmpty() && $question->type->isSearch();

        if ($mayNeedRelease && $this->cache->has(self::unknownSearchName($connection, $body))) {
            return $this->answerWhileFetching();
        }

        $answer = $this->connections->askFolder($connection, $body)->map(ProjectAnswer::fromReply(...));

        foreach ($answer as $reply) {
            $unknownSearch = $reply->refusal->filter(static fn (ProjectReadRefusal $refusal): bool => in_array(
                $refusal,
                [ProjectReadRefusal::Malformed, ProjectReadRefusal::NotAble],
                true,
            ));

            if ($question->type->isSearch() && $unknownSearch->isDefined()) {
                if ($program->isEmpty()) {
                    $refusalName = self::unknownSearchName($connection, $body);

                    if ($this->cache->add($refusalName, true, self::START_SECONDS)) {
                        $this->programs->fetch();
                    }

                    return $this->answerWhileFetching();
                }

                return new Some(ProjectAnswer::refused(ProjectReadRefusal::ProgramUnavailable));
            }
        }

        return $answer;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function start(LinkedFolder $folder): LinkedFolderState
    {
        $process = $this->processOf($folder);
        $version = $process->flatMap($this->versionOf(...));
        $program = $this->programs->sealed();
        $replaces = $this->needsNewProgram($process, $version, $program);

        if (! $replaces && $this->isStuck($folder, $process, $version)) {
            return LinkedFolderState::NotConnected;
        }

        $open = self::chatsIn($folder)->connected()->signedAfter(now());

        foreach ($open->latest('connected_until')->limit(1)->get() as $chat) {
            $previous = $replaces ? $process : new None();

            return $this->startIn($chat, $folder, $program, $previous);
        }

        return LinkedFolderState::NotConnected;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function takeKey(LinkedFolder $linked, string $folderKey): Option
    {
        $opener = Option::fromValue($this->cache->pull(self::openerNameOf($folderKey)));
        $sealed = Option::fromValue($this->cache->pull(self::keyNameOf($folderKey)));

        if ($opener->filter($linked->shows(...))->isEmpty()) {
            return new None();
        }

        return $sealed->map($this->encrypter->decryptString(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function copyOf(string $agentActorId): Option
    {
        return TerminalChat::query()
            ->forAgent($agentActorId)
            ->option()
            ->filter(static fn (TerminalChat $chat): bool => $chat->is_in_copy)
            ->map(static fn (TerminalChat $chat): LinkedFolder => LinkedFolder::ofCopy(
                $chat->project_id,
                hash('sha256', "{$chat->copyId()}:{$chat->driver_run_id}"),
                $agentActorId,
                $chat->copy_branch,
            ));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasProgram(): bool
    {
        return $this->programs->sealed()->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function programSignals(): array
    {
        return [MachineProgramEvent::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fetchProgramAgain(): void
    {
        if ($this->programs->sealed()->isEmpty()) {
            $this->programs->fetchAgain();
        }
    }

    /**
     * The answer while a release can still replace the reader that refused the search.
     *
     * @return Option<ProjectAnswer>
     */
    private function answerWhileFetching(): Option
    {
        if (! $this->programs->isRefused()) {
            return new Some(ProjectAnswer::preparing(ProjectReadRefusal::ProgramUnavailable));
        }

        return new Some(ProjectAnswer::refused(ProjectReadRefusal::ProgramUnavailable));
    }

    /**
     * Whether the last start used an older release or predates version tracking.
     *
     * @param  Option<string>  $process
     * @param  Option<string>  $version
     * @param  Option<SealedProgram>  $program
     * @return bool
     */
    private function needsNewProgram(
        Option $process = new None(),
        Option $version = new None(),
        Option $program = new None(),
    ): bool {
        return $process->isDefined() && $program->filter(
            static fn (SealedProgram $offered): bool => version_compare($offered->version, $version->getOrElse('0'), '>'),
        )->isDefined();
    }

    /**
     * The identifier used to route questions to readers of one program version.
     *
     * @param  LinkedFolder  $folder
     * @param  Option<string>  $version
     * @return string
     */
    private static function connectionOf(LinkedFolder $folder, Option $version = new None()): string
    {
        return $version->map(
            static fn (string $number): string => hash('sha256', "{$folder->linkKey}:{$number}"),
        )->getOrElse($folder->linkKey);
    }

    /**
     * The process most recently started for the folder.
     *
     * @param  LinkedFolder  $folder
     * @return Option<string>
     */
    private function processOf(LinkedFolder $folder): Option
    {
        return Option::fromValue($this->cache->get(self::processNameOf($folder)));
    }

    /**
     * The release used by a reader started since versions were recorded.
     *
     * @param  string  $process
     * @return Option<string>
     */
    private function versionOf(string $process): Option
    {
        return Option::fromValue($this->cache->get(self::versionNameOf($process)));
    }

    /**
     * Queues a stop for the previous reader on the terminal that ran it.
     *
     * @param  Option<string>  $previous
     * @return void
     */
    private function stopPrevious(Option $previous = new None()): void
    {
        foreach ($previous as $process) {
            $run = Option::fromValue($this->cache->get(self::runNameOf($process)));

            if ($run->isEmpty()) {
                $run = $this->legacyRunOf($process);
            }

            foreach ($run as $runId) {
                $this->processes->addStop($runId, $process);
            }
        }
    }

    /**
     * The run of a reader started before its run was recorded with its process.
     *
     * @param  string  $process
     * @return Option<string>
     */
    private function legacyRunOf(string $process): Option
    {
        return $this->startedSegments->segment($process)->flatMap(
            static fn (ShellSegmentTime $time): Option => TerminalChat::query()->forAgent($time->actorId())
                ->option()
                ->map(static fn (TerminalChat $chat): string => $chat->driver_run_id),
        );
    }

    /**
     * The chats whose terminal is in the folder: that of the agent of a copy, unless that is on another machine, or
     * those of a window in the linked folder itself.
     *
     * @param  LinkedFolder  $folder
     * @return ModelQuery<TerminalChat>
     */
    private static function chatsIn(LinkedFolder $folder): ModelQuery
    {
        foreach ($folder->agentActorId as $agentActorId) {
            return TerminalChat::query()->forAgent($agentActorId)->onOwnMachine();
        }

        return TerminalChat::query()->forProject($folder->projectId)->inLinkedFolder()->withTerminalWindow();
    }

    /**
     * Whether the program of an earlier start still runs, after the time a start takes, and answers nobody. Another one
     * would wait for the same disk.
     *
     * @param  LinkedFolder  $folder
     * @param  Option<string>  $process
     * @param  Option<string>  $version
     * @return bool
     */
    private function isStuck(LinkedFolder $folder, Option $process = new None(), Option $version = new None()): bool
    {
        $connection = self::connectionOf($folder, $version);

        if ($this->cache->has(self::startNameOf($connection))) {
            return false;
        }

        return $process->flatMap($this->startedSegments->segment(...))
            ->filter(static fn (ShellSegmentTime $time): bool => $time->isRunning())
            ->isDefined();
    }

    /**
     * Has the terminal start the program, unless it was told to a moment ago. A program the journal lacks is fetched
     * first, and one that could not be fetched says so. The service of the connections gets the digest of its key
     * here, in a job, as no web request reaches that service.
     *
     * @param  TerminalChat  $chat
     * @param  LinkedFolder  $folder
     * @param  Option<SealedProgram>  $offered
     * @param  Option<string>  $previous
     * @return LinkedFolderState
     */
    private function startIn(
        TerminalChat $chat,
        LinkedFolder $folder,
        Option $offered = new None(),
        Option $previous = new None(),
    ): LinkedFolderState {
        if ($offered->isEmpty()) {
            $this->programs->fetch();

            if ($this->programs->isRefused()) {
                return LinkedFolderState::ProgramUnavailable;
            }

            return LinkedFolderState::Preparing;
        }

        $program = $offered->get();
        $version = new Some($program->version);
        $connection = self::connectionOf($folder, $version);
        $startName = self::startNameOf($connection);
        $isFirst = $this->cache->add($startName, true, self::START_SECONDS);

        if (! $isFirst) {
            return LinkedFolderState::Preparing;
        }

        $key = Str::random(self::KEY_LENGTH);

        if (! $this->connections->expectFolder($connection, $key)) {
            $this->cache->forget($startName);

            return $this->stateAfterRefusal($folder);
        }

        $this->cache->forget(self::refusalsNameOf($folder));

        $sealedKey = $this->encrypter->encryptString($key);
        $until = now()->addMinutes(self::FETCH_MINUTES);

        $keyRequest = Str::random(self::KEY_LENGTH);

        $this->cache->put(self::openerNameOf($keyRequest), $folder->opener(), $until);
        $this->cache->put(self::keyNameOf($keyRequest), $sealedKey, $until);

        $start = TerminalProcessStartData::from([
            'process' => strtolower((string) Str::ulid()),
            'command' => $this->scriptFor($program, $folder, $keyRequest),
            'key' => Str::random(self::KEY_LENGTH),
        ]);

        $this->segments->registerProcess($chat->agent_actor_id, $start->process, $start->command, $start->key);

        $this->stopPrevious($previous);

        $until = now()->addDay();

        $this->cache->putMany([
            self::versionNameOf($start->process) => $program->version,
            self::runNameOf($start->process) => $chat->driver_run_id,
            self::processNameOf($folder) => $start->process,
        ], $until);

        $this->processes->addStart($chat->driver_run_id, $start);

        return LinkedFolderState::Preparing;
    }

    /**
     * Counts one more refusal in a row of the service of the connections and says what the folder is then.
     */
    private function stateAfterRefusal(LinkedFolder $folder): LinkedFolderState
    {
        $name = self::refusalsNameOf($folder);

        $this->cache->add($name, 0, now()->addMinutes(self::REFUSAL_MINUTES));

        if ($this->cache->increment($name) < self::REFUSALS_UNTIL_UNREACHABLE) {
            return LinkedFolderState::Preparing;
        }

        return LinkedFolderState::ServiceUnreachable;
    }

    /**
     * The name under which the cache counts the refusals in a row for the folder.
     */
    private static function refusalsNameOf(LinkedFolder $folder): string
    {
        return "terminals.folder-reader-refusals:{$folder->linkKey}";
    }

    /**
     * The name under which the cache holds that a start of the folder is under way.
     */
    private static function startNameOf(string $connection): string
    {
        return "terminals.folder-reader:{$connection}";
    }

    /**
     * The name under which the cache holds the process of the last start of the folder.
     */
    private static function processNameOf(LinkedFolder $folder): string
    {
        return "terminals.folder-reader-process:{$folder->linkKey}";
    }

    /**
     * The cache key for the release used by the process.
     */
    private static function versionNameOf(string $process): string
    {
        return "terminals.folder-reader-version:{$process}";
    }

    /**
     * The cache key for the terminal run that owns the reader process.
     */
    private static function runNameOf(string $process): string
    {
        return "terminals.folder-reader-run:{$process}";
    }

    /**
     * The cache key for a search that the reader refused while an update was unavailable.
     *
     * @param  string  $connection
     * @param  array<string, mixed>  $question
     * @return string
     */
    private static function unknownSearchName(string $connection, array $question): string
    {
        $digest = hash('sha256', serialize($question));

        return "terminals.folder-reader-unknown:{$connection}:{$digest}";
    }

    /**
     * The name under which the cache holds what opens a folder while its started program still has to fetch the key.
     */
    private static function openerNameOf(string $folderKey): string
    {
        return "terminals.folder-reader-opener:{$folderKey}";
    }

    /**
     * The name under which the cache holds the encrypted key until the started program fetches it.
     */
    private static function keyNameOf(string $folderKey): string
    {
        return "terminals.folder-reader-key:{$folderKey}";
    }

    /**
     * The text of the script: its values, and then the script that uses them.
     */
    private function scriptFor(SealedProgram $program, LinkedFolder $folder, string $keyRequest): string
    {
        $values = [
            'FOLDER_KEY' => $keyRequest,
            'PRIVATE_NAMES' => implode("\n", $this->providers->privateFiles()),
            'READS_COPY' => 'yes',
        ];

        foreach ($folder->path as $path) {
            $values['READS_COPY'] = 'no';
            $values['FOLDER'] = $path;
        }

        foreach (ProgramSystem::cases() as $system) {
            $name = str_replace('-', '_', $system->value);

            $values["PATH_{$name}"] = $this->urls->temporarySignedRoute(
                'terminals.files_program',
                now()->addMinutes(self::FETCH_MINUTES),
                ['system' => $system->value],
                absolute: false,
            );

            $values["DIGEST_{$name}"] = $program->digestOf($system);
        }

        $lines = array_map(self::lineOf(...), array_keys($values), $values);

        $scripts = array_map(fn (string $path): string => $this->files->get(base_path($path)), self::SCRIPTS);

        return implode("\n", [...$lines, ...$scripts]);
    }

    /**
     * The line that gives the variable its value, in single quotes so that the shell reads nothing in it.
     */
    private static function lineOf(string $name, string $value): string
    {
        return "{$name}='".str_replace("'", "'\\''", $value)."'";
    }
}
