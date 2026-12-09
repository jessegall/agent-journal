<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Agents\Models\AgentSession;
use App\Bus\JournalCommandDispatcher;
use App\Drivers\Contracts\DriverProtocol;
use App\Drivers\Data\KeptSubmission;
use App\Drivers\Dtos\DriverContext;
use App\Drivers\Dtos\DriverFrame;
use App\Drivers\Exceptions\LineSocketLost;
use App\Drivers\Exceptions\LineTooLong;
use App\Drivers\Support\DriverControlServer;
use App\Drivers\Support\KeptGeneration;
use App\Drivers\Support\LineSocket;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Commands\BeginDriverTurn\BeginDriverTurnCommand;
use App\Sessions\Commands\FinishDriverTurn\FinishDriverTurnCommand;
use App\Sessions\Commands\MarkSessionDriverReady\MarkSessionDriverReadyCommand;
use App\Sessions\Commands\StartSessionDriver\StartSessionDriverCommand;
use App\Sessions\Commands\StopSessionDriver\StopSessionDriverCommand;
use App\Sessions\Models\SessionTurn;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Permission;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Str;

/**
 * The one process that holds every kept provider's stdio: it starts a session's generation when a turn arrives and none
 * runs, writes each turn's prompt to it, and settles the turn from what the provider writes. A generation whose stdio
 * breaks is stopped; the next turn starts a new one.
 */
final class KeptDriverOwner
{
    /**
     * The seconds a new generation's provider is given to serve its socket.
     */
    private const int SOCKET_WAIT_SECONDS = 60;

    /**
     * The seconds each held generation is read for on one pass.
     */
    private const float READ_WAIT_SECONDS = 0.02;

    /**
     * The control socket's file in the root of the stdio folders.
     */
    private const string CONTROL_SOCKET = 'control.sock';

    /**
     * The seconds the control socket is waited on for a client on one pass.
     */
    private const float ACCEPT_WAIT_SECONDS = 0.05;

    /**
     * @var array<string, KeptGeneration>
     */
    private array $generations = [];

    private bool $isStopping = false;

    public function __construct(
        private readonly JournalCommandDispatcher $commands,
        private readonly DriverService $drivers,
        private readonly AgentContainerService $containers,
        private readonly FileService $files,
        #[Config('journal.accounts.driver_stdio_root')]
        private readonly string $driverStdio,
    ) {}

    /**
     * The owner's control socket under the root of the stdio folders, which only the owner, the dispatcher and the
     * agent daemon mount; no agent's container sees it.
     */
    public static function controlSocketIn(string $root): string
    {
        return "{$root}/".self::CONTROL_SOCKET;
    }

    /**
     * Serves until stopped: takes the turns the dispatcher hands over and reads every held generation in between; once
     * stopped, every generation is stopped with it.
     */
    public function serve(): void
    {
        $this->removeStaleSocket();
        $server = DriverControlServer::listen(self::controlSocketIn($this->driverStdio), $this);

        while (! $this->isStopping) {
            $server->serveNext(self::ACCEPT_WAIT_SECONDS);
            $this->poll();
        }

        $this->stopAll();
    }

    /**
     * Ends serving after the pass in hand.
     */
    public function stop(): void
    {
        $this->isStopping = true;
    }

    /**
     * Hands the session's reserved turn to its running generation, starting one first when none runs, and gives the
     * container and generation that took it.
     *
     * @throws LineSocketLost when a new generation's provider cannot be reached
     */
    public function submit(string $sessionId, string $turnId): KeptSubmission
    {
        $session = AgentSessionResolver::one($sessionId)->resolve();
        $turn = $session->turnOf($turnId)->get();

        $generation = $this->generations[$sessionId] ?? $this->startGeneration($session, $turn);

        $begin = new BeginDriverTurnCommand($sessionId, $turnId, $generation->context->generation);
        $this->commands->run('kept driver turn', $begin);
        $generation->take($turnId, $turn->prompt);

        return new KeptSubmission($generation->containerId, $generation->context->generation);
    }

    /**
     * Reads what each held generation wrote and settles the turns that ended; a generation whose stdio broke is
     * stopped.
     */
    private function poll(): void
    {
        foreach ($this->generations as $sessionId => $generation) {
            try {
                $this->read($generation);
            } catch (LineSocketLost|LineTooLong) {
                $this->stopGeneration($sessionId, $generation);
            }
        }
    }

    /**
     * Stops every held generation, as the owner ends.
     */
    private function stopAll(): void
    {
        foreach ($this->generations as $sessionId => $generation) {
            $this->stopGeneration($sessionId, $generation);
        }
    }

    /**
     * @throws LineSocketLost
     */
    private function startGeneration(AgentSession $session, SessionTurn $turn): KeptGeneration
    {
        $protocol = $this->drivers->keptProtocolOf($session->driver_key)->get();
        $generationId = (string) Str::uuid();

        $start = new StartSessionDriverCommand($session->id, $generationId);
        $this->commands->run('kept driver start', $start);

        $resumeId = $this->resumeIdOf($session->id);
        $context = new DriverContext($session->id, $generationId, $resumeId, $session->model, $session->effort);
        $this->prepareFolder($protocol, $context);
        $container = $this->containers->startKept($protocol, $session, $turn, $generationId);
        $stdio = LineSocket::connect($this->socketOf($context), self::SOCKET_WAIT_SECONDS);

        foreach ($protocol->open($context) as $input) {
            $stdio->writeLine($input->line);
        }

        $ready = new MarkSessionDriverReadyCommand($session->id, $resumeId, $generationId);
        $this->commands->run('kept driver ready', $ready);

        return $this->generations[$session->id] = new KeptGeneration($protocol, $context, $stdio, $container->id);
    }

    /**
     * Makes the generation's own stdio folder, open to the agent's user, with the provider's command in it.
     */
    private function prepareFolder(DriverProtocol $protocol, DriverContext $context): void
    {
        $folder = FilePath::in(RootFolder::DriverStdio, "{$context->sessionId}/{$context->generation}");
        $argv = json_encode($protocol->protocolCommand($context), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        $this->files->makeFolder($folder, Permission::Open);
        $this->files->write($folder->child('argv.json'), $argv);
    }

    /**
     * @throws LineSocketLost
     * @throws LineTooLong
     */
    private function read(KeptGeneration $generation): void
    {
        foreach ($generation->stdio->readLines(self::READ_WAIT_SECONDS) as $line) {
            $this->settle($generation, $line);
        }
    }

    private function settle(KeptGeneration $generation, string $line): void
    {
        $turnId = $generation->turnId();

        if ($turnId === null) {
            return;
        }

        $frames = $generation->protocol->receive($line, $generation->context);
        $endings = array_filter($frames, self::endsTurn(...));

        foreach ($endings as $frame) {
            $this->finish($generation, $turnId, $frame->type->isCompletion());
            $generation->release();
        }
    }

    private static function endsTurn(DriverFrame $frame): bool
    {
        return $frame->type->endsTurn();
    }

    private function finish(KeptGeneration $generation, string $turnId, bool $isCompleted): void
    {
        $context = $generation->context;
        $finish = new FinishDriverTurnCommand($context->sessionId, $turnId, $context->generation, $isCompleted);

        $this->commands->run('kept driver turn end', $finish);
    }

    private function stopGeneration(string $sessionId, KeptGeneration $generation): void
    {
        $turnId = $generation->turnId();

        if ($turnId !== null) {
            $this->finish($generation, $turnId, false);
        }

        $generation->stdio->close();
        unset($this->generations[$sessionId]);

        $stop = new StopSessionDriverCommand($sessionId, $generation->context->generation);
        $this->commands->run('kept driver stop', $stop);
    }

    /**
     * The id of the session the driver's provider resumes, or a new one for the driver's first generation.
     */
    private function resumeIdOf(string $sessionId): string
    {
        $session = AgentSessionResolver::one($sessionId)->resolve()->load('driver');

        return $session->driver?->resume_id ?? (string) Str::uuid();
    }

    /**
     * Removes the control socket an earlier owner left behind, so this one can listen.
     */
    private function removeStaleSocket(): void
    {
        $socket = FilePath::in(RootFolder::DriverStdio, self::CONTROL_SOCKET);

        if ($this->files->exists($socket)) {
            $this->files->delete($socket);
        }
    }

    private function socketOf(DriverContext $context): string
    {
        return "{$this->driverStdio}/{$context->sessionId}/{$context->generation}/stdio.sock";
    }
}
