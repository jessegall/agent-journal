<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Commands\RecordAccountUsage\RecordAccountUsageCommand;
use App\Engine\Drivers\Accounts\Data\RecordAccountUsageData;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\Data\ProgramImageData;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\Exceptions\ProgramStartRefused;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Publishing\AgentPublicationRunner;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordAgentSession\RecordAgentSessionCommand;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnReply;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use Closure;
use Illuminate\Support\Str;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Sends a prompt to an actor's program: starts the actor's driver, resuming the actor's session on that driver when it
 * has one, sends the prompt, stores the session the run reports and returns the turn's answer.
 */
final readonly class SessionRunner
{
    private const int TOKEN_LENGTH = 40;

    public function __construct(
        private DriverRegistry $drivers,
        private CommandBus $commands,
        private ProgramLauncher $launcher,
        private AccountProviderRegistry $providers,
        private AgentPublicationRunner $publications,
        private TurnPromptWriter $prompts,
    ) {}

    /**
     * Refuses a turn whose start would cut off what the agent still runs, such as a command in the background of its
     * container.
     */
    public function assertStartable(Actor $agent, SessionSettings $settings): void
    {
        foreach ($this->providers->ofAgentDriver($settings->driver) as $provider) {
            $start = $this->driverStartFor($agent, $settings)->programStart($provider->key(), []);

            $this->launcher->assertStartable($start);
        }
    }

    /**
     * Sends the agent the prompt and returns its reply with the run it worked in, if it gave one, resuming its session on
     * the driver when it has one.
     * The given work is done once the program runs and takes the prompt, so never for a turn that did not start.
     *
     * @param  Actor  $agent
     * @param  SessionSettings  $settings
     * @param  string  $prompt
     * @param  Closure(): void  $whenTaken
     * @return Option<TurnReply>
     */
    public function request(Actor $agent, SessionSettings $settings, string $prompt, Closure $whenTaken): Option
    {
        $start = $this->publications->publishedStartOf($agent, $this->imagedStartOf($agent, $settings));
        $collector = new TurnCollector();
        $this->runTurn($agent, $start, $settings, $prompt, $whenTaken, $collector);
        $this->recordUsage($settings, $collector);

        return $collector->turnReply();
    }

    /**
     * How the driver starts the agent's turn, on the image the launcher gives the agent's program, if it runs one.
     *
     * @throws ProgramStartRefused
     */
    private function imagedStartOf(Actor $agent, SessionSettings $settings): DriverStartOptions
    {
        $start = $this->driverStartFor($agent, $settings);
        $session = AgentSession::query()->ofActor($agent)->onDriver($settings->driver)->option();

        foreach ($this->providers->ofAgentDriver($settings->driver) as $provider) {
            foreach ($this->launcher->programImageFor($agent, $provider, $session) as $receipt) {
                return $start->withProgramImage($receipt);
            }
        }

        return $start;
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
     * Opens the driver run the turn's hooks and tools call with, kept by the hash of its token, with the receipt of the
     * image it runs on.
     *
     * @param  Actor  $agent
     * @param  SessionSettings  $settings
     * @param  string  $token
     * @param  Option<ProgramImageData>  $programImage
     * @return DriverRunResource
     */
    private function openDriverRun(
        Actor $agent,
        SessionSettings $settings,
        string $token,
        Option $programImage,
    ): DriverRunResource {
        $tokenHash = DriverRun::hashOf($token);

        $command = new CreateDriverRunCommand(
            $agent->getKey(),
            $settings->subject,
            $tokenHash,
            $settings->driver,
            new Some($settings->workingFolder),
            programImage: $programImage,
        );

        return $this->commands->dispatch($command);
    }

    /**
     * Runs one turn of the prompt under a driver run of its own, which ends with the turn also when the program fails,
     * and records the session the program ran in before the run ends; none when it was stopped before it got the
     * prompt.
     *
     * @param  Actor  $agent
     * @param  DriverStartOptions  $start
     * @param  SessionSettings  $settings
     * @param  string  $prompt
     * @param  Closure(): void  $whenTaken
     * @param  TurnCollector  $collector
     * @return void
     */
    private function runTurn(
        Actor $agent,
        DriverStartOptions $start,
        SessionSettings $settings,
        string $prompt,
        Closure $whenTaken,
        TurnCollector $collector,
    ): void {
        $token = Str::random(self::TOKEN_LENGTH);
        $driverRun = $this->openDriverRun($agent, $settings, $token, $start->programImage);
        $tokenedStart = $start->withEnvironment([DriverStartOptions::TOKEN_VARIABLE => $token]);

        $runId = $driverRun->id;

        $collector->origin = new Some(new RunOrigin($runId, $driverRun->actorId, $driverRun->subject));

        try {
            $sessionId = $this->runProgram($tokenedStart, $settings->driver, $runId, $prompt, $whenTaken, $collector);

            foreach ($sessionId as $usedId) {
                $this->recordSession($agent, $settings, $usedId, $runId);
            }

            $collector->refusedStopTexts = $this->textsOfRefusedStops($runId);
        } finally {
            $this->commands->dispatch(new EndDriverRunCommand($runId));
        }
    }

    /**
     * What the agent wrote at each stop of the run the journal refused, in order.
     *
     * @param  string  $runId
     * @return list<string>
     */
    private function textsOfRefusedStops(string $runId): array
    {
        $run = DriverRun::query()->findOrFail($runId);

        return $run->textsOfRefusedStops();
    }

    /**
     * Runs the driver's program on the prompt until it stops, and gives the session it ran in; none, without sending the
     * prompt, when a stop was requested while the program started.
     *
     * @param  DriverStartOptions  $start
     * @param  class-string<Driver>  $driver
     * @param  string  $runId
     * @param  string  $prompt
     * @param  Closure(): void  $whenTaken
     * @param  TurnCollector  $collector
     * @return Option<string>
     */
    private function runProgram(
        DriverStartOptions $start,
        string $driver,
        string $runId,
        string $prompt,
        Closure $whenTaken,
        TurnCollector $collector,
    ): Option {
        $run = $this->drivers->driverFor($driver)->start($start, $collector);

        if (DriverRun::query()->findOrFail($runId)->is_stop_requested) {
            $run->stop();

            return None::create();
        }

        $delivery = new PromptDelivery(self::beginNothing(...), $whenTaken);

        try {
            $run->send($this->prompts->promptFor($start, $prompt), $delivery);
        } finally {
            $run->stop();
        }

        return new Some($run->sessionId());
    }

    /**
     * Does nothing just before a prompt is handed over; the turn's work follows only once it was taken.
     */
    private static function beginNothing(): void {}

    /**
     * Records the session the agent's turn ran in, with the image its run ran on, while the run is still open, so its
     * next turn resumes it.
     */
    private function recordSession(Actor $agent, SessionSettings $settings, string $sessionId, string $runId): void
    {
        $agentId = $agent->getKey();
        $command = new RecordAgentSessionCommand($agentId, $settings->driver, $sessionId, $runId);

        $this->commands->dispatch($command);
    }

    /**
     * Adds the tokens the turn used to its account's week; a turn the program reported none for adds nothing.
     */
    private function recordUsage(SessionSettings $settings, TurnCollector $collector): void
    {
        if ($collector->usedTokens === 0) {
            return;
        }

        $data = RecordAccountUsageData::from(['usedTokens' => $collector->usedTokens]);

        $this->commands->dispatch(new RecordAccountUsageCommand($settings->accountId, $data));
    }

    /**
     * The session id the provider gave the agent on the driver, none when it has none.
     *
     * @param  Actor  $agent
     * @param  class-string<Driver>  $driver
     * @return Option<string>
     */
    private function providerSessionIdOf(Actor $agent, string $driver): Option
    {
        $session = AgentSession::query()->ofActor($agent)->onDriver($driver)->option();

        return $session->map(static fn (AgentSession $kept): string => $kept->provider_session_id);
    }
}
