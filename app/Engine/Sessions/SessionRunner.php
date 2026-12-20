<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Domains\Contracts\DomainRegistry;
use App\Engine\Drivers\Accounts\Commands\RecordAccountUsage\RecordAccountUsageCommand;
use App\Engine\Drivers\Accounts\Commands\RecordUsageLimits\RecordUsageLimitsCommand;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Data\RecordAccountUsageData;
use App\Engine\Drivers\Accounts\Data\RecordUsageLimitsData;
use App\Engine\Drivers\AgentImageResolver;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\Data\ProgramImageData;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\Exceptions\ProgramStartRefused;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Publishing\AgentFileInstaller;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordAgentSession\RecordAgentSessionCommand;
use App\Engine\Sessions\Contracts\TurnTextReceiver;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use Illuminate\Support\Str;
use Override;
use Spatie\LaravelData\Optional;

/**
 * Sends a prompt to an actor's program: starts the actor's driver, resuming the actor's session on that driver when it
 * has one, sends the prompt, stores the session the run reports and returns the turn's answer.
 */
final readonly class SessionRunner implements Contracts\SessionRunner
{
    /**
     * The variable that names the checked programs of the image a turn runs on, sorted and split by spaces.
     */
    public const string PROGRAMS_VARIABLE = 'JOURNAL_PROGRAMS';

    /**
     * The token length.
     */
    private const int TOKEN_LENGTH = 40;

    public function __construct(
        private DriverRegistry $drivers,
        private CommandBus $commands,
        private ProgramLauncher $launcher,
        private AccountProviderRegistry $providers,
        private AgentFileInstaller $installer,
        private AgentImageResolver $resolver,
        private DomainRegistry $domains,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function assertStartable(Actor $agent, SessionSettings $settings): void
    {
        $provider = $this->providers->ofDriver($settings->driver);
        $session = AgentSession::query()->forActor($agent)->onDriver($settings->driver)->option();
        $start = $this->driverStartFor($agent, $settings);

        foreach ($this->resolver->sourceImageFor($agent, $provider, $session) as $receipt) {
            $start = $start->withProgramImage($receipt);
        }

        $this->launcher->assertStartable($start->programStart($provider->key(), []));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function request(Actor $agent, SessionSettings $settings, string $prompt, PromptDelivery $delivery): Option
    {
        $start = $this->imagedStartOf($agent, $settings)->withInstructions($this->installer->folderInUseOf($agent));
        $collector = new TurnCollector();

        $this->runTurn($agent, $start, $settings, $prompt, $delivery, $collector);

        $this->recordUsage($settings, $collector);

        $this->recordUsageLimits($settings, $collector);

        return $collector->turnReply();
    }

    /**
     * How the driver starts the agent's turn, on the image the launcher gives the agent's program, if it runs one.
     *
     * @param  Actor  $agent
     * @param  SessionSettings  $settings
     * @return DriverStartOptions
     *
     * @throws ProgramStartRefused
     */
    private function imagedStartOf(Actor $agent, SessionSettings $settings): DriverStartOptions
    {
        $start = $this->driverStartFor($agent, $settings);
        $session = AgentSession::query()->forActor($agent)->onDriver($settings->driver)->option();

        $provider = $this->providers->ofDriver($settings->driver);

        foreach ($this->launcher->programImageFor($agent, $provider, $session) as $receipt) {
            $names = $receipt->programs;

            sort($names);

            $programs = new EnvironmentVariableBag()->with(self::PROGRAMS_VARIABLE, implode(' ', $names));

            return $start->withProgramImage($receipt)->withEnvironment($programs);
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
            $agent->actorId(),
            $settings->model,
            $settings->workingFolder,
            $newSessionId,
            accountId: new Some($settings->accountId),
            effort: new Some($settings->effort),
            resumedSessionId: $resumedSessionId,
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
        Option $programImage = new None(),
    ): DriverRunResource {
        $command = new CreateDriverRunCommand(
            $agent->actorId(),
            $settings->inboxId,
            DriverRun::hashOf($token),
            $settings->driver,
            workingFolder: new Some($settings->workingFolder),
            programImage: $programImage,
            folderKey: $settings->folderKey,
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
     * @param  PromptDelivery  $delivery  told when the program took the prompt
     * @param  TurnCollector  $collector
     * @return void
     */
    private function runTurn(
        Actor $agent,
        DriverStartOptions $start,
        SessionSettings $settings,
        string $prompt,
        PromptDelivery $delivery,
        TurnCollector $collector,
    ): void {
        $token = Str::random(self::TOKEN_LENGTH);
        $driverRun = $this->openDriverRun($agent, $settings, $token, $start->programImage);
        $tokenEnvironment = new EnvironmentVariableBag()->with(DriverStartOptions::TOKEN_VARIABLE, $token);
        $tokenedStart = $start->withEnvironment($tokenEnvironment);

        $runId = $driverRun->id;

        $origin = new RunOrigin($runId, $driverRun->actorId, $driverRun->subject);

        $collector->openRun($origin, $this->domains->extensionsOf(TurnTextReceiver::class));

        try {
            $sessionId = $this->runProgram($tokenedStart, $settings->driver, $runId, $prompt, $delivery, $collector);

            foreach ($sessionId as $usedId) {
                $this->recordSession($agent, $settings, $usedId, $runId);
            }

            $collector->refusedStopTexts = $this->textsOfRefusedStops($runId);
        } finally {
            $this->commands->dispatch(new EndDriverRunCommand($runId, $collector->contextPercent));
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
     * @param  PromptDelivery  $delivery  told when the program took the prompt
     * @param  TurnCollector  $collector
     * @return Option<string>
     */
    private function runProgram(
        DriverStartOptions $start,
        string $driver,
        string $runId,
        string $prompt,
        PromptDelivery $delivery,
        TurnCollector $collector,
    ): Option {
        $run = $this->drivers->driverFor($driver)->start($start, $collector);

        if (DriverRun::query()->findOrFail($runId)->is_stop_requested) {
            $run->stop();

            return None::create();
        }

        try {
            $run->send($start->promptWithPrograms($prompt), $delivery);
        } finally {
            $run->stop();
        }

        return new Some($run->sessionId());
    }

    /**
     * Records the session the agent's turn ran in, with the image its run ran on, while the run is still open, so its
     * next turn resumes it.
     */
    private function recordSession(Actor $agent, SessionSettings $settings, string $sessionId, string $runId): void
    {
        $agentId = $agent->actorId();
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

        $data = RecordAccountUsageData::new($collector->usedTokens);

        $this->commands->dispatch(new RecordAccountUsageCommand($settings->accountId, $data));
    }

    /**
     * Stores what the program reported in the turn of its account's subscription; a turn without a report stores nothing.
     */
    private function recordUsageLimits(SessionSettings $settings, TurnCollector $collector): void
    {
        $hasReport = $collector->subscription->isDefined() || $collector->usageLimits !== [];

        if (! $hasReport) {
            return;
        }

        $subscription = $collector->subscription->getOrCall(Optional::create(...));
        $data = RecordUsageLimitsData::new($collector->usageLimits, $subscription);

        $this->commands->dispatch(new RecordUsageLimitsCommand($settings->accountId, $data));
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
        $session = AgentSession::query()->forActor($agent)->onDriver($driver)->option();

        return $session->map(static fn (AgentSession $kept): string => $kept->provider_session_id);
    }
}
