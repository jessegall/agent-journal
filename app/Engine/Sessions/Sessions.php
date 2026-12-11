<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Drivers\DriverStart;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\DeleteDriverRun\DeleteDriverRunCommand;
use App\Engine\Sessions\Commands\RecordAgentSession\RecordAgentSessionCommand;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Support\Str;
use PhpOption\Option;

/**
 * Sends a prompt to an actor's program: starts the actor's driver, resuming the actor's session on that driver when it
 * has one, sends the prompt, stores the session the run reports and returns the turn's answer.
 */
final readonly class Sessions
{
    private const int TOKEN_LENGTH = 40;

    public function __construct(private DriverRegistry $drivers, private CommandBus $commands) {}

    /**
     * Sends the agent the prompt and returns its answer, resuming its session on the driver when it has one.
     */
    public function ask(Actor $agent, SessionSettings $settings, string $prompt): SessionAnswer
    {
        $resumed = $this->providerSessionOf($agent, $settings->driver);
        $newSessionId = (string) Str::uuid();

        $start = new DriverStart(
            $settings->accountId,
            $settings->model,
            $settings->workingDirectory,
            $resumed,
            $newSessionId,
        );

        $collector = new TurnCollector();
        $token = Str::random(self::TOKEN_LENGTH);
        $agentId = $agent->getKey();
        $tokenHash = DriverRun::hashOf($token);
        $driverRun = $this->commands->dispatch(new CreateDriverRunCommand($agentId, $settings->subject, $tokenHash));

        $tokenedStart = $start->withEnvironment([DriverStart::TOKEN_VARIABLE => $token]);
        $run = $this->drivers->driverFor($settings->driver)->start($tokenedStart, $collector);
        $run->send($prompt);
        $run->stop();
        $this->commands->dispatch(new DeleteDriverRunCommand($agentId, $driverRun->id));

        $command = new RecordAgentSessionCommand($agentId, $agentId, $settings->driver, $run->sessionId());
        $this->commands->dispatch($command);

        return $collector->answer();
    }

    /**
     * The session id the provider gave the agent on the driver, none when it has none.
     *
     * @return Option<string>
     */
    private function providerSessionOf(Actor $agent, string $driver): Option
    {
        $session = AgentSession::query()->forActor($agent)->onDriver($driver)->first();

        return Option::fromValue($session)->map(static fn (AgentSession $kept): string => $kept->provider_session_id);
    }
}
