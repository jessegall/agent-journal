<?php

declare(strict_types=1);

namespace Tests\Screens\JournalWalk;

use Closure;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * A local server that answers with the test's own application: a small relay takes each request, and the test answers it
 * between two looks at the terminal, so a script under test reads the real routes and menus.
 */
final class JournalServer
{
    /**
     * How many requests the relay takes at once.
     */
    private const int WORKERS = 4;

    /**
     * How long the server may take to start.
     */
    private const float START_SECONDS = 5.0;

    private readonly Filesystem $files;

    private readonly string $folder;

    private readonly int $port;

    private Process|null $process = null;

    /**
     * @param  Closure(RelayedRequest): array{status: int, headers: array<string, string>, body: string}  $application
     */
    public function __construct(private readonly Closure $application)
    {
        $this->files = new Filesystem();
        $this->folder = sys_get_temp_dir().'/journal-server-'.bin2hex(random_bytes(6));
        $this->port = self::freePort();

        $this->files->ensureDirectoryExists($this->folder);
    }

    /**
     * The address scripts reach the journal at.
     */
    public function origin(): string
    {
        return "http://127.0.0.1:{$this->port}";
    }

    /**
     * Starts answering.
     */
    public function start(): void
    {
        $php = (string) new PhpExecutableFinder()->find();

        $this->process = new Process([$php, '-S', "127.0.0.1:{$this->port}", __DIR__.'/relay.php'], $this->folder, [
            'JOURNAL_RELAY' => $this->folder,
            'PHP_CLI_SERVER_WORKERS' => (string) self::WORKERS,
        ]);

        $this->process->setTimeout(null);
        $this->process->disableOutput();
        $this->process->start();

        $this->waitUntilOpen();
    }

    /**
     * Whether the journal answers.
     */
    public function isRunning(): bool
    {
        return $this->process !== null;
    }

    /**
     * Answers every request that waits, and gives the method and address of each.
     *
     * @return list<string>
     */
    public function respond(): array
    {
        $answered = [];

        foreach ($this->files->glob("{$this->folder}/*.request") as $path) {
            $request = RelayedRequest::from($this->files->json($path));
            $response = ($this->application)($request);
            $file = substr($path, 0, -strlen('.request'));

            $this->files->delete($path);

            $this->files->put("{$file}.written", (string) json_encode($response));
            $this->files->move("{$file}.written", "{$file}.answer");

            $answered[] = "{$request->method} {$request->address}";
        }

        return $answered;
    }

    /**
     * Gives the terminal a moment to send its next request, and answers what came in.
     */
    public function awaitRequests(): void
    {
        usleep(20_000);

        $this->respond();
    }

    /**
     * Stops answering, as a journal that is down.
     */
    public function stop(): void
    {
        $this->process?->stop(1);

        $this->process = null;
    }

    /**
     * Stops the server and removes its folder.
     */
    public function dispose(): void
    {
        $this->stop();

        $this->files->deleteDirectory($this->folder);
    }

    /**
     * Waits until the relay takes requests.
     */
    private function waitUntilOpen(): void
    {
        $deadline = microtime(true) + self::START_SECONDS;

        while (microtime(true) < $deadline) {
            $socket = @stream_socket_client("tcp://127.0.0.1:{$this->port}", timeout: 0.2);

            if ($socket !== false) {
                fclose($socket);

                return;
            }

            usleep(20_000);
        }

        throw new RuntimeException('The local journal server did not start.');
    }

    /**
     * A port nothing listens on.
     */
    private static function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');

        if ($socket === false) {
            throw new RuntimeException('No free port was found.');
        }

        $name = (string) stream_socket_get_name($socket, false);

        fclose($socket);

        return (int) substr((string) strrchr($name, ':'), 1);
    }
}
