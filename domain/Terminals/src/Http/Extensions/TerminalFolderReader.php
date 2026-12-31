<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Drivers\Data\TerminalProcessStartData;
use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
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
        return $this->connections->askFolder($folder->linkKey, $question->body())->map(ProjectAnswer::fromReply(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function start(LinkedFolder $folder): LinkedFolderState
    {
        if ($this->isStuck($folder)) {
            return LinkedFolderState::NotConnected;
        }

        $open = self::chatsIn($folder)->connected()->signedAfter(now());

        foreach ($open->latest('connected_until')->limit(1)->get() as $chat) {
            return $this->startIn($chat, $folder);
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
     */
    private function isStuck(LinkedFolder $folder): bool
    {
        if ($this->cache->has(self::startNameOf($folder))) {
            return false;
        }

        return Option::fromValue($this->cache->get(self::processNameOf($folder)))
            ->flatMap($this->startedSegments->segment(...))
            ->filter(static fn (ShellSegmentTime $time): bool => $time->isRunning())
            ->isDefined();
    }

    /**
     * Has the terminal start the program, unless it was told to a moment ago. A program the journal lacks is fetched
     * first, and one that could not be fetched says so. The service of the connections gets the digest of its key
     * here, in a job, as no web request reaches that service.
     */
    private function startIn(TerminalChat $chat, LinkedFolder $folder): LinkedFolderState
    {
        $program = $this->programs->sealed();

        if ($program->isEmpty()) {
            $this->programs->fetch();

            if ($this->programs->isRefused()) {
                return LinkedFolderState::ProgramUnavailable;
            }

            return LinkedFolderState::Preparing;
        }

        $startName = self::startNameOf($folder);
        $isFirst = $this->cache->add($startName, true, self::START_SECONDS);

        if (! $isFirst) {
            return LinkedFolderState::Preparing;
        }

        $key = Str::random(self::KEY_LENGTH);

        if (! $this->connections->expectFolder($folder->linkKey, $key)) {
            $this->cache->forget($startName);

            return $this->stateAfterRefusal($folder);
        }

        $this->cache->forget(self::refusalsNameOf($folder));

        $sealedKey = $this->encrypter->encryptString($key);
        $until = now()->addMinutes(self::FETCH_MINUTES);

        $this->cache->put(self::openerNameOf($folder->linkKey), $folder->opener(), $until);
        $this->cache->put(self::keyNameOf($folder->linkKey), $sealedKey, $until);

        $start = TerminalProcessStartData::from([
            'process' => strtolower((string) Str::ulid()),
            'command' => $this->scriptFor($program->get(), $folder),
            'key' => Str::random(self::KEY_LENGTH),
        ]);

        $this->segments->registerProcess($chat->agent_actor_id, $start->process, $start->command, $start->key);

        $this->cache->put(self::processNameOf($folder), $start->process, now()->addDay());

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
    private static function startNameOf(LinkedFolder $folder): string
    {
        return "terminals.folder-reader:{$folder->linkKey}";
    }

    /**
     * The name under which the cache holds the process of the last start of the folder.
     */
    private static function processNameOf(LinkedFolder $folder): string
    {
        return "terminals.folder-reader-process:{$folder->linkKey}";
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
    private function scriptFor(SealedProgram $program, LinkedFolder $folder): string
    {
        $values = [
            'FOLDER_KEY' => $folder->linkKey,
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
