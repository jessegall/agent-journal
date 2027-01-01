<?php

declare(strict_types=1);

namespace Tests\Screens\JournalWalk;

use Closure;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Process;
use Override;
use Tests\Support\RecordedDocker;
use Tests\Support\ScreenWalk\TouredMachine;
use Tests\Support\ScreenWalk\WalkedScreen;

/**
 * A user's machine with the journal command installed and a project folder linked to a journal the test answers for.
 */
final class JournalCommandMachine implements TouredMachine
{
    /**
     * The commit of the client installed on the machine.
     */
    public const string COMMIT = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    /**
     * A driver that ends as soon as it is started, and first notes in its chat folder that the journal ended the chat when
     * the machine says so.
     */
    private const string DRIVER = <<<'SHELL'
        #!/bin/sh
        config=${CLAUDE_CONFIG_DIR:-${CODEX_HOME:-}}
        [ ! -f "$HOME/chat-ends" ] || [ -z "$config" ] || : > "$config/disconnected"
        SHELL;

    /**
     * The machine's own tools the command uses beside those every script's world has.
     */
    private const array TOOLS = [
        'find', 'git', 'mkfifo', 'paste', 'readlink', 'sha256sum', 'sort', 'tar', 'tty', 'wc',
    ];

    public readonly RecordedDocker $world;

    private readonly Filesystem $files;

    /**
     * The screens the machine's own files hold and those the journal answered with, by their key.
     *
     * @var array<string, WalkedScreen>
     */
    private array $screens = [];

    /**
     * The keys of the screens the terminal showed.
     *
     * @var array<string, true>
     */
    private array $shown = [];

    /**
     * @var list<string>
     */
    private array $temporaryBefore = [];

    /**
     * @param  JournalServer  $server
     * @param  list<string>  $arguments  what the user types after journal
     * @param  Closure(self): void|null  $meanwhile  what happens in the journal while the user looks
     */
    public function __construct(
        private readonly JournalServer $server,
        private readonly array $arguments = [],
        private readonly Closure|null $meanwhile = null,
    ) {
        $this->world = RecordedDocker::missing();
        $this->files = new Filesystem();

        $this->installClient();

        foreach (self::TOOLS as $tool) {
            $this->world->addExecutable($tool, "#!/bin/sh\nexec /usr/bin/{$tool} \"\$@\"\n");
        }

        $this->world->addExecutable('claude', self::DRIVER);
        $this->world->addExecutable('codex', self::DRIVER);
    }

    /**
     * The project folder the command runs in.
     */
    public function projectFolder(): string
    {
        return $this->world->home.'/project';
    }

    /**
     * The folder of a linked journal in the project.
     */
    public function serverFolder(string $name = 'journal.example'): string
    {
        return "{$this->projectFolder()}/.journal/{$name}";
    }

    /**
     * Links the project folder to the journal with the key, as the project page's link line does.
     */
    public function link(string $key, string $name = 'journal.example'): self
    {
        $this->files->ensureDirectoryExists($this->serverFolder($name));

        $this->files->put($this->serverFolder($name).'/origin', $this->server->origin()."\n");
        $this->files->put($this->serverFolder($name).'/key', "{$key}\n");

        $this->files->copy(
            self::root().'/domain/Projects/resources/terminal/journal-command.sh',
            $this->projectFolder().'/.journal/journal',
        );

        return $this;
    }

    /**
     * Notes the project folder and its journals as linked by the user, as the link line does.
     */
    public function noteLinks(): self
    {
        $folder = realpath($this->projectFolder());
        $journalFolders = $this->files->directories("{$this->projectFolder()}/.journal");

        $lines = array_map(
            fn (string $server): string => "{$folder}\t".basename($server)."\t{$this->server->origin()}\n",
            $journalFolders,
        );

        $this->files->put($this->world->home.'/.local/share/journal/linked-folders', implode('', $lines));

        return $this;
    }

    /**
     * Adds the files of a machine with a worker that reports one active agent.
     *
     * @param  array<string, string>  $menuFiles
     * @return self
     */
    public function connectMachine(array $menuFiles): self
    {
        $folder = $this->world->home.'/.config/journal/connect';

        foreach ($menuFiles as $name => $contents) {
            $file = "{$folder}/menu/{$name}";

            $this->files->ensureDirectoryExists(dirname($file));
            $this->files->put($file, $contents);
        }

        $worker = <<<'SH'
            #!/bin/sh
            folder=${1%/*}
            . "$folder/menu/lib/machine-process.sh"
            mkdir "$folder/worker" || exit 1
            note_machine_process "$folder/worker/pid" "$$"
            trap 'rm -f -- "$folder/worker/pid"; rmdir "$folder/worker"' 0
            trap 'exit 0' TERM INT
            printf '%s\n' '{"name":"Laptop 2","label":"Online","active":1,"limit":2,"projects":1,"agents":[{"runId":"01234567890123456789012345","name":"Ada","project":"Atlas","driver":"Codex","status":"Running"}]}' > "$folder/state/dashboard.json"
            while kill -0 "$3" 2> /dev/null || [ -f "$folder/state/background" ]; do
                sleep 0.1 &
                wait "$!"
            done
            SH;

        $this->files->put("{$folder}/machine.json", '{"name":"Laptop 2"}');
        $this->files->put("{$folder}/connect-worker.sh", $worker);
        $this->files->copy(
            self::root().'/domain/Terminals/resources/terminal/connect-window.sh',
            "{$folder}/connect-window.sh",
        );

        return $this;
    }

    /**
     * Leaves a chat folder with a login in it, as chats did before their logins moved out of the project.
     */
    public function addOldLogin(): self
    {
        $this->files->ensureDirectoryExists($this->serverFolder().'/oldchat');

        $this->files->put($this->serverFolder().'/oldchat/auth.json', '{}');

        return $this;
    }

    /**
     * Leaves an earlier Claude Code session of the project folder in the home, where Claude Code keeps it.
     */
    public function addResumableSession(): self
    {
        $name = (string) preg_replace('/[^A-Za-z0-9]/', '-', (string) realpath($this->projectFolder()));
        $folder = "{$this->world->home}/.claude/projects/{$name}";

        $this->files->ensureDirectoryExists($folder);

        $this->files->put("{$folder}/session-one.jsonl", '{"type":"ai-title","aiTitle":"Fix the login"}'.PHP_EOL);

        return $this;
    }

    /**
     * The journal ends each chat while its driver runs.
     */
    public function endChats(): self
    {
        $this->files->put($this->world->home.'/chat-ends', 'yes');

        return $this;
    }

    /**
     * Gives the client a repository with the commit it was installed from and a newer one; gives back the newer one.
     */
    public function addNewerCommit(): string
    {
        $clients = "{$this->world->home}/.local/share/journal";
        $repository = "{$this->world->home}/repository";

        Process::run(['git', 'init', '--quiet', $repository])->throw();

        $installed = $this->addCommit($repository);

        $this->files->moveDirectory("{$clients}/".self::COMMIT, "{$clients}/{$installed}");

        $this->files->put("{$clients}/{$installed}/repository", "{$repository}\n");
        $this->files->put("{$clients}/current", "{$installed}\n");

        return $this->addCommit($repository);
    }

    /**
     * Puts a docker and a systemctl on the machine that do whatever they are told.
     */
    public function addDocker(): self
    {
        $this->world->addExecutable('docker', "#!/bin/sh\nexit 0\n");
        $this->world->addExecutable('systemctl', "#!/bin/sh\nexit 0\n");

        return $this;
    }

    /**
     * Lets the clock the scripts read run a minute for every second.
     */
    public function quickenClock(): self
    {
        $script = <<<'SHELL'
            #!/bin/sh
            [ "$*" = +%s ] || exec /usr/bin/date "$@"
            echo $((($(/usr/bin/date +%s) - STARTED) * 60 + STARTED))
            SHELL;

        $this->world->addExecutable('date', str_replace('STARTED', (string) time(), $script));

        return $this;
    }

    /**
     * Gives the project a repository with one tracked file.
     */
    public function addProjectHistory(string $name, string $text): self
    {
        $folder = $this->projectFolder();
        $this->files->put("{$folder}/{$name}", $text);
        Process::path($folder)->run(['git', 'init', '--quiet'])->throw();
        Process::path($folder)->run(['git', 'add', '--', $name])->throw();
        $this->addCommit($folder);

        return $this;
    }

    /**
     * Notes a conversation that runs in the project now, its driver calling with the token.
     */
    public function addRunningChat(string $session, string $token, string $driver): self
    {
        $folder = "{$this->serverFolder()}/chats/{$session}";

        $this->files->ensureDirectoryExists($folder);

        $this->files->put("{$folder}/token", $token);

        $contents = (string) json_encode([
            'folder' => realpath($this->projectFolder()),
            'pid' => getmypid(),
            'driver' => $driver,
            'started' => '09:00',
        ]);

        $this->files->put("{$folder}/running.json", $contents);

        return $this;
    }

    /**
     * Whether the terminal showed the screen.
     */
    public function hasShown(string $screen): bool
    {
        return isset($this->shown[$screen]);
    }

    /**
     * Whether the machine has the screen, from its own files or from the journal; a plain terminal shows it at once.
     */
    public function hasReceived(string $screen): bool
    {
        return isset($this->screens[$screen]);
    }

    /**
     * Keeps the screen the journal answered with, so it is known when the terminal shows it.
     *
     * @param  array<string, mixed>  $screen
     * @return void
     */
    public function addScreen(array $screen): void
    {
        $key = $screen['key'].(isset($screen['values']['item']) ? " {$screen['values']['item']}" : '');

        $this->screens[$key] = WalkedScreen::fromJson($key, $screen);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function command(): string
    {
        $this->temporaryBefore = $this->temporaryEntries();

        $folder = escapeshellarg($this->projectFolder());
        $launcher = escapeshellarg(self::root().'/domain/Projects/resources/terminal/journal-command.sh');
        $arguments = implode(' ', array_map(escapeshellarg(...), $this->arguments));

        return 'sh -c '.escapeshellarg("cd {$folder} && exec sh {$launcher} {$arguments}");
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function environment(): array
    {
        return $this->world->worldEnvironment();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function screenShowing(string $shown): WalkedScreen|null
    {
        $plain = WalkedScreen::plain($shown);
        $best = null;
        $bestCount = 0;

        foreach ($this->screens as $screen) {
            $count = $screen->matchCount($plain);

            if ($count !== null && $count > $bestCount) {
                $best = $screen;
                $bestCount = $count;
            }
        }

        if ($best !== null) {
            $this->shown[$best->key] = true;
        }

        return $best;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function typedAt(WalkedScreen $screen, int $visit): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function attend(): array
    {
        $answered = $this->server->respond();

        if ($this->meanwhile !== null) {
            ($this->meanwhile)($this);
        }

        return $answered;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function leftovers(): array
    {
        return [
            ...array_values(array_diff($this->temporaryEntries(), $this->temporaryBefore)),
            ...$this->runningCommands(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dispose(): void
    {
        $this->server->dispose();

        $this->world->stop();
    }

    /**
     * Puts the client's files on the machine as the installer does, beside an empty project, and knows the screens among them.
     */
    private function installClient(): void
    {
        $this->files->ensureDirectoryExists($this->projectFolder());

        $clients = $this->world->home.'/.local/share/journal';
        $client = "{$clients}/".self::COMMIT;
        $lines = $this->files->lines(self::root().'/installer/client-files.txt')->filter();

        foreach ($lines as $line) {
            [$target, $source] = explode("\t", $line);
            $path = dirname("{$client}/{$target}");

            $this->files->ensureDirectoryExists($path);
            $this->files->copy(self::root()."/{$source}", "{$client}/{$target}");
            $this->files->chmod("{$client}/{$target}", fileperms(self::root()."/{$source}") & 0777);

            $isScreen = preg_match('~^(offline|continue|transfer|browser)/.*\.json$~', $target) === 1;

            if ($isScreen) {
                $key = basename($target, '.json');
                $screen = $this->files->json("{$client}/{$target}");

                $this->screens[$key] = WalkedScreen::fromJson($key, $screen);
            }
        }

        $this->files->put("{$client}/repository", "https://example.com/journal\n");
        $this->files->put("{$clients}/current", self::COMMIT."\n");
    }

    /**
     * Adds an empty commit to the repository; gives its hash.
     */
    private function addCommit(string $repository): string
    {
        $author = ['-c', 'user.name=Test', '-c', 'user.email=test@example.test'];
        $commit = ['commit', '--quiet', '--allow-empty', '--message', 'change'];

        Process::path($repository)->run(['git', ...$author, ...$commit])->throw();

        return trim(Process::path($repository)->run(['git', 'rev-parse', 'HEAD'])->throw()->output());
    }

    /**
     * The commands that still run with this machine's home, such as a reader in the background the script forgot. A pause
     * of less than a second ends by itself, so the last one of a worker that was just stopped is none.
     *
     * @return list<string>
     */
    private function runningCommands(): array
    {
        $commands = [];

        foreach (glob('/proc/[0-9]*') ?: [] as $process) {
            $environment = explode("\0", (string) @file_get_contents("{$process}/environ"));

            if (in_array("HOME={$this->world->home}", $environment, true)) {
                $commands[] = trim(str_replace("\0", ' ', (string) @file_get_contents("{$process}/cmdline")));
            }
        }

        return array_values(preg_grep('/^(?:sleep 0\.\d+)?$/', $commands, PREG_GREP_INVERT));
    }

    /**
     * The temporary files and folders in the machine's temporary folder, and what stands in the folder of the screens,
     * which itself stays for the next screen of its user.
     *
     * @return list<string>
     */
    private function temporaryEntries(): array
    {
        $entries = array_map(basename(...), [
            ...glob($this->world->home.'/tmp.*') ?: [],
            ...glob($this->world->home.'/journal-*') ?: [],
            ...glob($this->world->home.'/journal-menu-*/*') ?: [],
        ]);

        return array_values(preg_grep('/^journal-menu-\d+$/', $entries, PREG_GREP_INVERT));
    }

    /**
     * The project's folder.
     */
    private static function root(): string
    {
        return dirname(__DIR__, 3);
    }
}
