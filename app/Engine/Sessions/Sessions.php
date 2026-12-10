<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Drivers\DriverStart;
use App\Engine\Sessions\Commands\RecordAgentSession\RecordAgentSessionCommand;
use App\Engine\Sessions\Models\AgentSession;
use Illuminate\Support\Str;
use PhpOption\Option;

/**
 * Puts a prompt to an actor's program: it starts the actor's driver, resuming its session on that driver when it has
 * one, sends the prompt, keeps the session the run reports and answers the turn.
 */
final readonly class Sessions
{
    public function __construct(private DriverRegistry $drivers, private CommandBus $commands) {}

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

        $run = $this->drivers->driverFor($settings->driver)->start($start, $collector);
        $run->send($prompt);
        $run->stop();

        $agentId = $agent->getKey();
        $command = new RecordAgentSessionCommand($agentId, $agentId, $settings->driver, $run->sessionId());
        $this->commands->dispatch($command);

        return $collector->answer();
    }

    /**
     * @return Option<string>
     */
    private function providerSessionOf(Actor $agent, string $driver): Option
    {
        $session = AgentSession::query()->forActor($agent)->onDriver($driver)->first();

        return Option::fromValue($session)->map(static fn (AgentSession $kept): string => $kept->provider_session_id);
    }
}
