<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers;

use App\Deprecated\Accounts\AccountLoginService;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\JournalCommandDispatcher;
use App\Deprecated\Drivers\Contracts\ContainerDriver;
use App\Deprecated\Drivers\Data\KeptSubmission;
use App\Deprecated\Drivers\Dtos\DriverContext;
use App\Deprecated\Drivers\Dtos\DriverFrame;
use App\Deprecated\Drivers\Enums\DriverFrameType;
use App\Deprecated\Drivers\Exceptions\LineSocketLost;
use App\Deprecated\Drivers\Exceptions\LineTooLong;
use App\Deprecated\Drivers\Support\DriverControlServer;
use App\Deprecated\Drivers\Support\KeptGeneration;
use App\Deprecated\Drivers\Support\LineSocket;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Commands\BeginDriverTurn\BeginDriverTurnCommand;
use App\Deprecated\Sessions\Commands\FinishDriverTurn\FinishDriverTurnCommand;
use App\Deprecated\Sessions\Commands\MarkSessionDriverReady\MarkSessionDriverReadyCommand;
use App\Deprecated\Sessions\Commands\RecordTurnThinking\RecordTurnThinkingCommand;
use App\Deprecated\Sessions\Commands\RemoveStoppingDrivers\RemoveStoppingDriversCommand;
use App\Deprecated\Sessions\Commands\ReplaceSessionToken\ReplaceSessionTokenCommand;
use App\Deprecated\Sessions\Commands\StartSessionDriver\StartSessionDriverCommand;
use App\Deprecated\Sessions\Commands\StopLeftBehindDrivers\StopLeftBehindDriversCommand;
use App\Deprecated\Sessions\Commands\StopSessionDriver\StopSessionDriverCommand;
use App\Deprecated\Sessions\Data\TurnFailure;
use App\Deprecated\Sessions\Models\SessionToken;
use App\Deprecated\Sessions\Models\SessionTurn;
use App\Deprecated\Sessions\TurnTokenFactory;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\Permission;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Str;
use PhpOption\Option;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Drivers\AgentContainerService;

/**
 * The one process that holds every kept provider's stdio: it starts a session's generation when a turn arrives and none
 * runs, writes each turn's prompt to it, and settles the turn from what the provider writes. A generation whose stdio
 * breaks is stopped; the next turn starts a new one.
 *
 * @deprecated
 */
final class KeptDriverOwner
{
    /**
     * The seconds a new generation's provider is given to serve its socket.
     */
    private const int SOCKET_WAIT_SECONDS = 60;

    /**
     * The seconds a provider is given to answer its handshake.
     */
    private const int READY_WAIT_SECONDS = 60;

    /**
     * The seconds a provider is given to end the turn it was asked to stop.
     */
    private const int INTERRUPT_WAIT_SECONDS = 5;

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
     * The seconds between two passes that remove the containers of drivers told to stop.
     */
    private const int REMOVAL_PASS_SECONDS = 10;

    /**
     * @var array<string, KeptGeneration>
     */
    private array $generations = [];

    private bool $isStopping = false;

    /**
     * When the owner next looks for generations to release.
     */
    private CarbonImmutable|null $nextSweepAt = null;

    /**
     * When the owner next removes the containers of drivers told to stop.
     */
    private CarbonImmutable|null $nextRemovalAt = null;

    public function __construct(
        private readonly JournalCommandDispatcher $commands,
        private readonly DriverService $drivers,
        private readonly AgentContainerService $containers,
        private readonly FileService $files,
        private readonly TurnTokenFactory $tokens,
        private readonly AccountLoginService $accounts,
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
        $this->commands->run('kept drivers left behind', new StopLeftBehindDriversCommand());
        $this->commands->run('kept drivers stopping', new RemoveStoppingDriversCommand());
        $server = DriverControlServer::listen(self::controlSocketIn($this->driverStdio), $this);

        while (! $this->isStopping) {
            $server->serveNext(self::ACCEPT_WAIT_SECONDS);
            $this->settleTurns();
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
     * @throws StartRefused when the session is ending, or a new generation's provider refuses to open its session
     */
    public function submit(string $sessionId, string $turnId): KeptSubmission
    {
        $session = AgentSessionResolver::one($sessionId)->resolve()->load('driver');
        $turn = $session->turnOf($turnId)->get();
        $this->admit($session);

        $generation = $this->generations[$sessionId] ?? $this->startGeneration($session, $turn);

        $begin = new BeginDriverTurnCommand($sessionId, $turnId, $generation->context->generation);
        $this->commands->run('kept driver turn', $begin);
        $generation->take($turnId, $turn->prompt);

        return new KeptSubmission($generation->containerId, $generation->context->generation);
    }

    /**
     * Releases the session's generation when it keeps no driver now, and refuses a session that is ending, so stop
     * intent always comes before a turn that arrives at the same time.
     *
     * @throws StartRefused when the session is ending
     */
    private function admit(AgentSession $session): void
    {
        $this->release([$session]);

        if ($session->isLeaving()) {
            throw StartRefused::sessionLeaving($session->id);
        }
    }

    /**
     * Reads what each held generation wrote and settles the turns that ended; a generation whose stdio broke is
     * stopped.
     */
    public function settleTurns(): void
    {
        foreach ($this->generations as $sessionId => $generation) {
            try {
                $this->read($generation);
            } catch (LineSocketLost|LineTooLong) {
                $this->stopGeneration($sessionId, $generation);
            }
        }

        $this->sweep();
    }

    /**
     * Once a second, releases the generations whose session ended or departs, or that idled past their deadline, even
     * with no work coming in.
     */
    private function sweep(): void
    {
        $now = CarbonImmutable::now();
        $this->removeStoppingDrivers($now);
        $isWaiting = $this->nextSweepAt?->greaterThan($now) === true;
        $hasNothingToSweep = $this->generations === [] || $isWaiting;

        if ($hasNothingToSweep) {
            return;
        }

        $this->nextSweepAt = $now->addSecond();
        $held = AgentSessionResolver::collection(array_keys($this->generations))->resolve();
        $sessions = EloquentCollection::make($held)->load('driver');
        $this->release($sessions->all());
    }

    /**
     * Every few seconds, even with no generation held, removes the containers of drivers told to stop whose removal is
     * due, so a removal Docker could not make is tried again.
     */
    private function removeStoppingDrivers(CarbonImmutable $now): void
    {
        if ($this->nextRemovalAt?->greaterThan($now) === true) {
            return;
        }

        $this->nextRemovalAt = $now->addSeconds(self::REMOVAL_PASS_SECONDS);
        $this->commands->run('kept drivers stopping', new RemoveStoppingDriversCommand());
    }

    /**
     * Stops the held generation of each session that keeps no driver now: a session that ended or departs, a driver
     * that idled past its deadline or that the idle stop already ended; at the deadline itself the generation takes no
     * more turns.
     *
     * @param  array<int, AgentSession>  $sessions  read with their drivers
     */
    private function release(array $sessions): void
    {
        $now = CarbonImmutable::now();

        foreach ($sessions as $session) {
            $generation = $this->generations[$session->id] ?? null;
            $isReleased = $generation !== null && $this->keepsNoDriver($session, $generation, $now);

            if ($isReleased) {
                $this->stopGeneration($session->id, $generation);
            }
        }
    }

    private function keepsNoDriver(AgentSession $session, KeptGeneration $generation, CarbonImmutable $now): bool
    {
        $isIdleDue = $session->driver?->isIdleDueAt($now) === true;
        $hasStopped = $session->runningDriverIn($generation->context->generation)->isEmpty();

        return $session->isLeaving() || $isIdleDue || $hasStopped;
    }

    /**
     * Interrupts the turn the generation runs and lets the provider end it, for at most a few seconds.
     */
    private function interrupt(KeptGeneration $generation): void
    {
        $deadline = microtime(true) + self::INTERRUPT_WAIT_SECONDS;

        try {
            $this->writeInterrupt($generation);

            while ($generation->turnId() !== null && microtime(true) < $deadline) {
                $this->read($generation);
            }
        } catch (LineSocketLost|LineTooLong $lost) {
            $this->failTurn($generation, TurnFailure::driverLost($lost->getMessage()));
        }
    }

    /**
     * Fails the turn the generation still runs, as its provider ended without ending it.
     */
    private function failTurn(KeptGeneration $generation, TurnFailure $failure): void
    {
        $turnId = $generation->turnId();

        if ($turnId !== null) {
            $this->finish($generation, $turnId, $generation->lostTurnFailure($failure));
            $generation->release();
        }
    }

    /**
     * @throws LineSocketLost
     */
    private function writeInterrupt(KeptGeneration $generation): void
    {
        if ($generation->turnId() !== null) {
            $generation->interrupt();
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
     * @throws StartRefused when the provider refuses to open its session
     */
    private function startGeneration(AgentSession $session, SessionTurn $turn): KeptGeneration
    {
        $protocol = $this->drivers->containerDriver($session->driver_key);
        $generationId = (string) Str::uuid();

        $start = new StartSessionDriverCommand($session->id, $generationId);
        $sessionToken = $this->tokens->make($turn->asResource());
        $digest = SessionToken::digestOf($sessionToken);
        $token = new ReplaceSessionTokenCommand($session->id, $digest);
        $this->commands->run('kept driver start', $start);
        $this->commands->run('kept driver token', $token);

        $loaded = AgentSessionResolver::one($session->id)->resolve()->load('driver');
        $starting = DriverContext::ofGeneration($loaded, $generationId);
        $this->prepareFolder($protocol, $starting);
        $container = $this->containers->startKept($protocol, $session, $turn, $generationId);
        $stdio = LineSocket::connect($this->socketOf($starting), self::SOCKET_WAIT_SECONDS);
        $opening = $this->open($stdio, $protocol, $starting);

        if ($opening->type === DriverFrameType::Failed) {
            $this->endGeneration($stdio, $starting);

            throw StartRefused::providerSessionRefused($opening->text);
        }

        $context = $starting->resumingAs($opening->text);

        $ready = new MarkSessionDriverReadyCommand($session->id, $context->resumeId, $generationId);
        $this->commands->run('kept driver ready', $ready);

        $run = $session->runFor($turn);
        $secrets = $this->knownSecretsOf($run->account, $sessionToken);

        return $this->generations[$session->id] = new KeptGeneration(
            $protocol,
            $context,
            $stdio,
            $container->id,
            $secrets,
        );
    }

    /**
     * Makes the generation's own stdio folder, open to the agent's user, with the provider's command in it.
     */
    private function prepareFolder(ContainerDriver $protocol, DriverContext $context): void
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

        $isThinkingDue = $generation->thinking()->isDue(hrtime(true) / 1e9);

        if ($isThinkingDue) {
            $this->recordThinking($generation);
        }
    }

    private function settle(KeptGeneration $generation, string $line): void
    {
        $turnId = $generation->turnId();

        if ($turnId === null) {
            return;
        }

        foreach ($generation->protocol->receive($line, $generation->context) as $frame) {
            $this->settleFrame($generation, $turnId, $frame);
        }
    }

    /**
     * An accepted prompt names the provider's turn; a frame that ends the turn finishes it.
     */
    private function settleFrame(KeptGeneration $generation, string $turnId, DriverFrame $frame): void
    {
        if ($frame->type === DriverFrameType::PromptAccepted) {
            $generation->accept($frame->text);
        }

        if ($frame->type === DriverFrameType::Thinking) {
            $generation->thinking()->take($frame->text);
        }

        if ($frame->type->endsTurn()) {
            $this->finish($generation, $turnId, self::failureOf($frame));
            $generation->release();
        }
    }

    /**
     * Why a frame that ends the turn failed it: none when the turn completed, the provider's reason when it failed.
     */
    private static function failureOf(DriverFrame $frame): TurnFailure|null
    {
        if ($frame->type === DriverFrameType::Completed) {
            return null;
        }

        return TurnFailure::providerFailed($frame->text);
    }

    private function finish(KeptGeneration $generation, string $turnId, TurnFailure|null $failure = null): void
    {
        $this->endThinking($generation, $failure);

        $context = $generation->context;
        $finish = new FinishDriverTurnCommand($context->sessionId, $turnId, $context->generation, $failure);

        $this->commands->run('kept driver turn end', $finish);
    }

    /**
     * Hands the turn's held thinking over as it ends: all of it when the turn completed, only what the mask already
     * proved safe when it broke off.
     */
    private function endThinking(KeptGeneration $generation, TurnFailure|null $failure = null): void
    {
        $thinking = $generation->thinking();

        if ($failure === null) {
            $thinking->finish();
        } else {
            $thinking->discard();
        }

        $this->recordThinking($generation);
    }

    /**
     * Records the thinking the generation's turn holds as its next batch.
     */
    private function recordThinking(KeptGeneration $generation): void
    {
        $batch = $generation->thinking()->drain();
        $turnId = $generation->turnId();
        $hasNothingToRecord = $batch->isEmpty() || $turnId === null;

        if ($hasNothingToRecord) {
            return;
        }

        $context = $generation->context;
        $thinking = $batch->get();

        $record = new RecordTurnThinkingCommand(
            $context->sessionId,
            $turnId,
            $context->generation,
            $thinking->sequence,
            $thinking->text,
        );

        $this->commands->run('kept driver thinking', $record);
    }

    /**
     * Every secret the generation's container holds: its session token and the account's login; none when the login
     * cannot be read.
     *
     * @return Option<list<string>>
     */
    private function knownSecretsOf(string $accountId, string $sessionToken): Option
    {
        return $this->accounts->knownSecretsOf($accountId)->map(fn (array $secrets) => [
            ...$secrets,
            $sessionToken,
        ]);
    }

    private function stopGeneration(string $sessionId, KeptGeneration $generation): void
    {
        $this->interrupt($generation);
        $this->failTurn($generation, TurnFailure::interruptOutlasted(self::INTERRUPT_WAIT_SECONDS));

        unset($this->generations[$sessionId]);

        $this->endGeneration($generation->stdio, $generation->context);
    }

    /**
     * Closes the generation's stdio, marks it stopping and removes its container, which completes the stop once
     * Docker confirms it; the provider session it ran or was asked to resume is kept, never replaced by a blank one
     * behind the owner's back.
     */
    private function endGeneration(LineSocket $stdio, DriverContext $context): void
    {
        $stdio->close();

        $stop = new StopSessionDriverCommand($context->sessionId, $context->generation);
        $this->commands->run('kept driver stop', $stop);
        $this->commands->run('kept drivers stopping', new RemoveStoppingDriversCommand());
    }

    /**
     * Writes the provider's handshake and waits for the frame that settles it: ready, naming the provider's session,
     * or failed, saying why the provider refused it.
     *
     * @throws LineSocketLost when the provider never answers
     * @throws LineTooLong
     */
    private function open(LineSocket $stdio, ContainerDriver $protocol, DriverContext $context): DriverFrame
    {
        foreach ($protocol->open($context) as $input) {
            $stdio->writeLine($input->line);
        }

        $deadline = microtime(true) + self::READY_WAIT_SECONDS;

        while (microtime(true) < $deadline) {
            $line = $stdio->readLine(self::READY_WAIT_SECONDS);
            $frames = $protocol->receive($line, $context);
            $settling = array_find($frames, self::settlesOpening(...));

            if ($settling !== null) {
                return $settling;
            }
        }

        throw LineSocketLost::at($this->socketOf($context), 'the provider never answered its handshake');
    }

    private static function settlesOpening(DriverFrame $frame): bool
    {
        return in_array($frame->type, [DriverFrameType::Ready, DriverFrameType::Failed], true);
    }

    /**
     * Removes the control socket an earlier owner left behind, so this one can listen.
     */
    private function removeStaleSocket(): void
    {
        $socket = FilePath::in(RootFolder::DriverStdio, self::CONTROL_SOCKET);

        if ($this->files->isSocket($socket)) {
            $this->files->delete($socket);
        }
    }

    private function socketOf(DriverContext $context): string
    {
        return "{$this->driverStdio}/{$context->sessionId}/{$context->generation}/stdio.sock";
    }
}
