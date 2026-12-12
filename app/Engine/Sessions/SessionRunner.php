<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordAgentSession\RecordAgentSessionCommand;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use Illuminate\Support\Str;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Sends a prompt to an actor's program: starts the actor's driver, resuming the actor's session on that driver when it
 * has one, sends the prompt, stores the session the run reports and returns the turn's answer.
 */
final readonly class SessionRunner
{
    private const int TOKEN_LENGTH = 40;

    public function __construct(private DriverRegistry $drivers, private CommandBus $commands) {}

    /**
     * Sends the agent the prompt and returns its answer, resuming its session on the driver when it has one.
     */
    public function request(Actor $agent, SessionSettings $settings, string $prompt): SessionReply
    {
        $start = $this->driverStartFor($agent, $settings);
        $collector = new TurnCollector();
        $token = Str::random(self::TOKEN_LENGTH);
        $driverRun = $this->openDriverRun($agent, $settings, $token);
        $sessionId = $this->runTurn($start, $settings, $token, $prompt, $collector);
        $this->commands->dispatch(new EndDriverRunCommand($driverRun->id));
        $this->recordSession($agent, $settings, $sessionId);

        return $collector->reply();
    }

    /**
     * How the driver starts the agent's turn: its account, model and folder, resuming its last session on the driver.
     */
    private function driverStartFor(Actor $agent, SessionSettings $settings): DriverStartOptions
    {
        $resumedSessionId = $this->providerSessionIdOf($agent, $settings->driver);
        $newSessionId = (string) Str::uuid();

        return new DriverStartOptions(
            $agent->getKey(),
            new Some($settings->accountId),
            $settings->model,
            new Some($settings->effort),
            $settings->workingFolder,
            $resumedSessionId,
            $newSessionId,
            mounts: $settings->mounts,
        );
    }

    /**
     * Opens the driver run the turn's hooks and tools call with, kept by the hash of its token.
     */
    private function openDriverRun(Actor $agent, SessionSettings $settings, string $token): DriverRunResource
    {
        $tokenHash = DriverRun::hashOf($token);
        $command = new CreateDriverRunCommand($agent->getKey(), $settings->subject, $tokenHash, $settings->driver);

        return $this->commands->dispatch($command);
    }

    /**
     * Runs one turn of the prompt on the driver with the run's token, and gives the session the program ran in.
     */
    private function runTurn(
        DriverStartOptions $start,
        SessionSettings $settings,
        string $token,
        string $prompt,
        TurnCollector $collector,
    ): string {
        $tokenedStart = $start->withEnvironment([DriverStartOptions::TOKEN_VARIABLE => $token]);
        $run = $this->drivers->driverFor($settings->driver)->start($tokenedStart, $collector);
        $run->send($prompt);
        $run->stop();

        return $run->sessionId();
    }

    /**
     * Records the session the agent's turn ran in, so its next turn resumes it.
     */
    private function recordSession(Actor $agent, SessionSettings $settings, string $sessionId): void
    {
        $agentId = $agent->getKey();
        $command = new RecordAgentSessionCommand($agentId, $settings->driver, $sessionId);
        $this->commands->dispatch($command);
    }

    /**
     * The session id the provider gave the agent on the driver, none when it has none.
     *
     * @param  class-string<Driver>  $driver
     * @return Option<string>
     */
    private function providerSessionIdOf(Actor $agent, string $driver): Option
    {
        $session = AgentSession::query()->ofActor($agent)->onDriver($driver)->option();

        return $session->map(static fn (AgentSession $kept): string => $kept->provider_session_id);
    }
}
