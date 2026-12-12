<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\Mount;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\ProgramConnection;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\Contracts\TerminalConnection;
use App\Engine\Drivers\ProgramStartOptions;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * Runs a provider's program in its own agent container. socat serves the program's input and output on a socket in a
 * folder the journal shares with the container, and the connection reads and writes it line by line.
 */
final readonly class DockerProgramLauncher implements ProgramLauncher
{
    /**
     * socat serves the program's input and output on the shared socket. After the journal ends the program's input, it
     * keeps reading the answer for up to an hour instead of its default half second.
     */
    private const array COMMAND = [
        'socat',
        '-t',
        '3600',
        'UNIX-LISTEN:'.Mount::DRIVER_STDIO_FOLDER.'/stdio.sock,unlink-early,mode=0666',
        'EXEC:/usr/local/bin/journal-provider',
    ];

    /**
     * The same, with the program in a pseudo-terminal of its own session, so it runs as it does for a user.
     */
    private const array TERMINAL_COMMAND = [
        'socat',
        '-t',
        '3600',
        'UNIX-LISTEN:'.Mount::DRIVER_STDIO_FOLDER.'/stdio.sock,unlink-early,mode=0666',
        'EXEC:/usr/local/bin/journal-provider,pty,setsid,ctty,stderr',
    ];

    private const string CONTAINER_PREFIX = 'journal-run-';

    /**
     * The host name the agent image's hook relay reaches the journal at.
     */
    private const string JOURNAL_HOST = 'journal';

    private const int SHARED_FOLDER_MODE = 0777;

    public function __construct(
        private DockerService $docker,
        private AgentImageBuilder $images,
        private Filesystem $files,
        private LoginFileWriter $logins,
        private AccountProviderRegistry $providers,
        #[Config('journal.accounts.driver_stdio_root')]
        private string $stdioRoot,
        #[Config('journal.docker.journal_address')]
        private string $journalAddress,
    ) {}

    /**
     * Starts the program in a Docker container and gives the line connection to it.
     */
    public function launch(ProgramStartOptions $start): ProgramConnection
    {
        $socket = $this->startContainer($start, self::COMMAND);

        return new SocketConnection($socket);
    }

    /**
     * Starts the program in a terminal in a Docker container and gives the terminal connection to it.
     */
    public function launchTerminal(ProgramStartOptions $start): TerminalConnection
    {
        $socket = $this->startContainer($start, self::TERMINAL_COMMAND);

        return new SocketTerminal($socket);
    }

    /**
     * Starts the program's agent container with socat serving it as the command says, and gives its socket.
     *
     * @param  list<string>  $command
     * @return ContainerSocket
     */
    private function startContainer(ProgramStartOptions $start, array $command): ContainerSocket
    {
        $image = $this->images->imageFor($start->program);
        $this->docker->buildImage($image);

        $launchId = strtolower((string) Str::ulid());
        $source = "{$this->stdioRoot}/{$launchId}";
        $argv = json_encode([$start->program, ...$start->arguments], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $this->files->ensureDirectoryExists($source);
        // The program runs as the agent image's own user, which must be able to make its socket in the folder.
        $this->files->chmod($source, self::SHARED_FOLDER_MODE);
        $this->files->put("{$source}/argv.json", $argv);

        $stdio = new Mount($source, Mount::DRIVER_STDIO_FOLDER, false);

        $containerStart = new ContainerStart(
            image: $image->name(),
            name: self::CONTAINER_PREFIX.$launchId,
            command: $command,
            environment: $start->environment,
            hosts: [self::JOURNAL_HOST => $this->journalAddress],
            mounts: [$stdio, ...$this->loginMountsOf($start)],
            workingFolder: $start->workingDirectory,
        );

        $container = $this->docker->startContainer($containerStart);

        return new ContainerSocket("{$source}/stdio.sock", $this->docker, $container->id);
    }

    /**
     * The account's login, mounted read-only where the program reads it, and its sessions' transcripts beside it; none
     * when the start names no account.
     *
     * @return list<Mount>
     */
    private function loginMountsOf(ProgramStartOptions $start): array
    {
        if ($start->accountId->isEmpty()) {
            return [];
        }

        $accountId = $start->accountId->get();
        $provider = $this->providers->of($start->program);
        $missing = AccountRefused::loginMissing($accountId, $start->program);
        $account = Account::findById($accountId)->getOrThrow($missing);
        $account->assertProvider($provider);
        $loginSource = $this->logins->loginPathOf($account->id, $provider);
        $sessionsSource = $this->logins->sessionsPathOf($account->id);

        return [
            new Mount($loginSource, $provider->loginFilePathInContainer(), true),
            new Mount($sessionsSource, $provider->sessionsPathInContainer(), false),
        ];
    }
}
