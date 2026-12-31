<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Drivers\Data\TerminalProcessStartData;
use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ShellSegmentWriter;
use Domain\Machines\Contracts\FolderConnections;
use Domain\Machines\Contracts\SealedProgramSource;
use Domain\Machines\Dto\SealedProgram;
use Domain\Machines\Enums\ProgramSystem;
use Domain\Projects\Contracts\LinkedFolderReader;
use Domain\Projects\Dto\LinkedFolder;
use Domain\Projects\Dto\ProjectAnswer;
use Domain\Projects\Dto\ProjectQuestion;
use Domain\Projects\Enums\LinkedFolderState;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Cache\Repository;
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

    public function __construct(
        private FolderConnections $connections,
        private SealedProgramSource $programs,
        private ShellSegmentWriter $segments,
        private TerminalProcessQueue $processes,
        private AccountProviderRegistry $providers,
        private Repository $cache,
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
        $open = self::chatsIn($folder)->connected()->signedAfter(now());

        foreach ($open->latest('connected_until')->limit(1)->get() as $chat) {
            $this->startIn($chat, $folder);

            return LinkedFolderState::Preparing;
        }

        return LinkedFolderState::NotConnected;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function takeKey(LinkedFolder $linked, string $folderKey): Option
    {
        $opener = Option::fromValue($this->cache->pull(self::keyNameOf($folderKey)));

        if ($opener->filter($linked->shows(...))->isEmpty()) {
            return new None();
        }

        $key = Str::random(self::KEY_LENGTH);

        return Option::when($this->connections->expectFolder($folderKey, $key), $key);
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
     * Has the terminal start the program, unless it was told to a moment ago; a program the journal lacks is fetched first.
     */
    private function startIn(TerminalChat $chat, LinkedFolder $folder): void
    {
        $program = $this->programs->sealed();

        if ($program->isEmpty()) {
            $this->programs->fetch();

            return;
        }

        $isFirst = $this->cache->add("terminals.folder-reader:{$folder->linkKey}", true, self::START_SECONDS);

        if (! $isFirst) {
            return;
        }

        $this->cache->put(self::keyNameOf($folder->linkKey), $folder->opener(), now()->addMinutes(self::FETCH_MINUTES));

        $start = TerminalProcessStartData::from([
            'process' => strtolower((string) Str::ulid()),
            'command' => $this->scriptFor($program->get(), $folder),
            'key' => Str::random(self::KEY_LENGTH),
        ]);

        $this->segments->registerProcess($chat->agent_actor_id, $start->process, $start->command, $start->key);

        $this->processes->addStart($chat->driver_run_id, $start);
    }

    /**
     * The name under which the cache holds what opens a folder while its started program still has to fetch the key.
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
