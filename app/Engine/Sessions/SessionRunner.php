<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Accounts\Commands\RecordAccountUsage\RecordAccountUsageCommand;
use App\Engine\Drivers\Accounts\Commands\RecordUsageLimits\RecordUsageLimitsCommand;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Data\RecordAccountUsageData;
use App\Engine\Drivers\Accounts\Data\RecordUsageLimitsData;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\AgentImageResolver;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Drivers\Contracts\LaunchableDriver;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\Enums\ImageResumeBlock;
use App\Engine\Drivers\Exceptions\DriverStartRefused;
use App\Engine\Drivers\Exceptions\SessionNotResumed;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Drivers\WebAccessReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Publishing\AgentFileInstaller;
use App\Engine\Publishing\Contracts\FilePublisher;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\CutOffDriverRun\CutOffDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordAgentSession\RecordAgentSessionCommand;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Contracts\TurnTextReceiver;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Exceptions\TurnBrokenOff;
use App\Engine\Sessions\Exceptions\TurnFailed;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use Illuminate\Support\Str;
use Override;
use Spatie\LaravelData\Optional;
use Throwable;

/**
 * Sends a prompt to an actor's driver: starts the actor's driver, resuming the actor's session on that driver when it
 * has one, sends the prompt, stores the session the run reports and returns the turn's answer.
 */
final readonly class SessionRunner implements Contracts\SessionRunner
{
    /**
     * The variable that names the checked commands of the image a turn runs on, sorted and split by spaces.
     */
    public const string COMMANDS_VARIABLE = 'JOURNAL_COMMANDS';

    /**
     * The variable that holds after how many tokens the driver compacts its context.
     */
    public const string CONTEXT_WINDOW_VARIABLE = 'JOURNAL_CONTEXT_WINDOW';

    private const int TOKEN_LENGTH = 40;

    /**
     * The variable with the Git servers a turn reaches through the journal, with a space between them.
     */
    public const string GIT_SERVERS_VARIABLE = 'JOURNAL_GIT_SERVERS';

    public function __construct(
        private DriverRegistry $drivers,
        private CommandBus $commands,
        private DriverLauncher $launcher,
        private AccountProviderRegistry $providers,
        private AgentFileInstaller $installer,
        private FilePublisher $publisher,
        private AgentImageResolver $resolver,
        private Journal $journal,
        private RunTextLog $texts,
        private CompactionWindowReader $windows,
        private GitIdentityReader $gitIdentity,
        private WebAccessReader $webAccess,
        private SessionFetcher $sessions,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stepsOf(Actor $agent, SessionSettings $settings): array
    {
        $provider = $this->providers->ofDriver($settings->driver);
        $session = AgentSession::query()->forActor($agent)->onDriver($settings->driver)->option();
        $folder = $this->publisher->folderOf($agent->actorId());
        $start = $this->driverStartFor($agent, $settings, $session)->withInstructions($folder);

        foreach ($this->resolver->sourceImageFor($agent, $provider, $session) as $receipt) {
            $start = $start->withDriverImage($receipt);
        }

        return $this->launcher->stepsOf($start->processStart($provider->key(), []));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function assertImageReady(Actor $agent, string $driver): void
    {
        $provider = $this->providers->ofDriver($driver);
        $session = AgentSession::query()->forActor($agent)->onDriver($driver)->option();

        if ($this->resolver->sourceImageFor($agent, $provider, $session)->isEmpty()) {
            $this->launcher->assertImageReady($provider);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function request(Actor $agent, SessionSettings $settings, string $prompt, PromptDelivery $delivery): Option
    {
        $collector = $this->collectTurn($agent, $settings, $prompt, $delivery);

        $this->recordUsageLimits($settings, $collector);

        return $collector->turnReply();
    }

    /**
     * Collects the requested turn in the agent's conversation, which is brought to the account of the turn first. When the
     * driver refuses it all the same it is looked for once more, and the turn begins a new one when it is nowhere.
     */
    private function collectTurn(
        Actor $agent,
        SessionSettings $settings,
        string $prompt,
        PromptDelivery $delivery,
    ): TurnCollector {
        $this->launchableDriverOf($settings);

        $accountId = $settings->accountId;

        $session = AgentSession::query()
            ->forActor($agent)
            ->onDriver($settings->driver)
            ->option()
            ->filter(fn (AgentSession $session): bool => $this->sessions->bring($session->asResource(), $accountId));

        try {
            return $this->collectTurnIn($agent, $settings, $prompt, $delivery, $session);
        } catch (SessionNotResumed $refusal) {
            $refused = $session->getOrThrow($refusal);
            $isFound = $this->sessions->fetch($refused->asResource(), $accountId);
            $found = $session->filter(static fn (): bool => $isFound);

            return $this->collectTurnIn($agent, $settings, $prompt, $delivery, $found);
        }
    }

    /**
     * Collects the requested turn in the session, returning to the previous image if starting on the new one refused the
     * conversation.
     *
     * @param  Actor  $agent
     * @param  SessionSettings  $settings
     * @param  string  $prompt
     * @param  PromptDelivery  $delivery
     * @param  Option<AgentSession>  $session
     * @return TurnCollector
     *
     * @throws SessionNotResumed when the driver does not take up the conversation of the session
     */
    private function collectTurnIn(
        Actor $agent,
        SessionSettings $settings,
        string $prompt,
        PromptDelivery $delivery,
        Option $session = new None(),
    ): TurnCollector {
        $folder = $this->installer->folderInUseOf($agent);
        $start = $this->imagedStartOf($agent, $settings, $session)->withInstructions($folder);
        $previous = $this->previousImageOf($start, $session);
        $collector = new TurnCollector($start->compactWindow);

        if ($previous->isDefined()) {
            $start = $start->movingSession();
        }

        try {
            if (! $this->runTurn($agent, $start, $settings, $prompt, $delivery, $collector)) {
                $refused = $previous->get()->withResumeBlock(ImageResumeBlock::ResumeFailed);
                $fallback = $this->startOnImage($this->driverStartFor($agent, $settings, $session), $refused);
                $collector = new TurnCollector($start->compactWindow);

                $this->runTurn($agent, $fallback->withInstructions($folder), $settings, $prompt, $delivery, $collector);
            }
        } finally {
            // A turn that failed used its tokens all the same.
            $this->recordUsage($settings, $collector);
        }

        return $collector;
    }

    /**
     * The driver of the settings, once it is one the journal starts itself on their account.
     */
    private function launchableDriverOf(SessionSettings $settings): LaunchableDriver
    {
        $account = Account::query()->findOrFail($settings->accountId);

        return $this->drivers->launchableFor($settings->driver, $account);
    }

    /**
     * How the driver starts the agent's turn, on the image the launcher gives the agent's driver, if it runs one.
     *
     * @param  Actor  $agent
     * @param  SessionSettings  $settings
     * @param  Option<AgentSession>  $session
     * @return DriverStartOptions
     *
     * @throws DriverStartRefused
     */
    private function imagedStartOf(
        Actor $agent,
        SessionSettings $settings,
        Option $session = new None(),
    ): DriverStartOptions {
        $start = $this->driverStartFor($agent, $settings, $session);

        $provider = $this->providers->ofDriver($settings->driver);

        foreach ($this->launcher->driverImageFor($agent, $provider, $session) as $receipt) {
            return $this->startOnImage($start, $receipt);
        }

        return $start;
    }

    /**
     * The old image, when this start is moving a saved conversation to another one.
     *
     * @param  DriverStartOptions  $start
     * @param  Option<AgentSession>  $session
     * @return Option<DriverImageData>
     */
    private function previousImageOf(DriverStartOptions $start, Option $session = new None()): Option
    {
        $digest = $start->driverImage->map(static fn (DriverImageData $image): string => $image->imageDigest);

        return $session
            ->flatMap(static fn (AgentSession $kept): Option => $kept->driver_image)
            ->filter(static fn (DriverImageData $image): bool => $digest->reject($image->imageDigest)->isDefined());
    }

    /**
     * The driver's start with the checked command names of the image it runs on.
     */
    private function startOnImage(DriverStartOptions $start, DriverImageData $receipt): DriverStartOptions
    {
        $names = $receipt->commands;

        sort($names);

        $commands = new EnvironmentVariableBag()->with(self::COMMANDS_VARIABLE, implode(' ', $names));

        return $start->withDriverImage($receipt)->withEnvironment($commands);
    }

    /**
     * The start with its window in the environment, from which the driver's hooks report at how many tokens the context
     * is full; a driver that chooses its own window reports it itself.
     */
    private static function sizedStartOf(DriverStartOptions $start): DriverStartOptions
    {
        if ($start->compactWindow === 0) {
            return $start;
        }

        return $start->withEnvironment(
            new EnvironmentVariableBag()->with(self::CONTEXT_WINDOW_VARIABLE, (string) $start->compactWindow),
        );
    }

    /**
     * The Git servers of the turn as a variable, empty when there is none, so a server that is gone is forgotten too.
     */
    private static function gitServersOf(SessionSettings $settings): EnvironmentVariableBag
    {
        return new EnvironmentVariableBag()->with(self::GIT_SERVERS_VARIABLE, implode(' ', $settings->gitServers));
    }

    /**
     * How the driver starts the agent's turn: its account, model and folder, resuming its last session on the driver.
     *
     * @param  Actor  $agent
     * @param  SessionSettings  $settings
     * @param  Option<AgentSession>  $session
     * @return DriverStartOptions
     */
    private function driverStartFor(
        Actor $agent,
        SessionSettings $settings,
        Option $session = new None(),
    ): DriverStartOptions {
        $resumedSessionId = $session->map(static fn (AgentSession $kept): string => $kept->provider_session_id);
        $newSessionId = (string) Str::uuid();
        $hasWebTools = $this->webAccess->allowsWeb($agent->actorId());
        $provider = $this->providers->ofDriver($settings->driver);

        return new DriverStartOptions(
            $agent->actorId(),
            $settings->model,
            $settings->workingFolder,
            $newSessionId,
            accountId: new Some($settings->accountId),
            effort: new Some($settings->effort),
            resumedSessionId: $resumedSessionId,
            mounts: $settings->mounts,
            hasDriverTools: $settings->hasDriverTools,
            compactWindow: $this->windows->windowFor($provider, $settings->compactWindow),
            hasWebTools: $hasWebTools,
        );
    }

    /**
     * Opens the driver run the turn's hooks and tools call with, kept by the hash of its token, with the receipt of the
     * image it runs on.
     *
     * @param  Actor  $agent
     * @param  SessionSettings  $settings
     * @param  string  $token
     * @param  Option<DriverImageData>  $driverImage
     * @return DriverRunResource
     */
    private function openDriverRun(
        Actor $agent,
        SessionSettings $settings,
        string $token,
        Option $driverImage = new None(),
    ): DriverRunResource {
        $command = new CreateDriverRunCommand(
            $agent->actorId(),
            $settings->recordId,
            DriverRun::hashOf($token),
            $settings->driver,
            workingFolder: new Some($settings->workingFolder),
            driverImage: $driverImage,
            folderKey: $settings->folderKey,
            addedSubjects: $settings->addedSubjects,
        );

        return $this->commands->dispatch($command);
    }

    /**
     * Runs one turn of the prompt under a driver run of its own, which ends with the turn also when the driver fails,
     * and records the session the driver ran in before the run ends; none when it was stopped before it got the
     * prompt. A run whose driver was gone before its turn ended is cut off, so its agent goes on by itself.
     *
     * @param  Actor  $agent
     * @param  DriverStartOptions  $start
     * @param  SessionSettings  $settings
     * @param  string  $prompt
     * @param  PromptDelivery  $delivery  told when the driver took the prompt
     * @param  TurnCollector  $collector
     * @return bool false when the new image could not start the conversation before receiving the prompt
     *
     * @throws TurnBrokenOff when the driver was gone before its turn ended
     */
    private function runTurn(
        Actor $agent,
        DriverStartOptions $start,
        SessionSettings $settings,
        string $prompt,
        PromptDelivery $delivery,
        TurnCollector $collector,
    ): bool {
        // The account may have changed while the image was made ready.
        $driver = $this->launchableDriverOf($settings);
        $token = Str::random(self::TOKEN_LENGTH);
        $driverRun = $this->openDriverRun($agent, $settings, $token, $start->driverImage);
        $tokenEnvironment = new EnvironmentVariableBag()->with(DriverStartOptions::TOKEN_VARIABLE, $token);

        $tokenedStart = self::sizedStartOf($start)
            ->withEnvironment($this->gitIdentity->variablesFor($settings->accountId))
            ->withEnvironment(self::gitServersOf($settings))
            ->withEnvironment($tokenEnvironment);

        $origin = new RunOrigin($driverRun->id, $driverRun->actorId, $driverRun->subject);

        $receivers = $this->journal->extensions()->implementing(TurnTextReceiver::class)->make();

        $collector->openRun($origin, [...$receivers, new RunTextKeeper($this->texts)]);

        try {
            $isStarted = $this->playTurn(
                $agent,
                $driver,
                $tokenedStart,
                $settings,
                $origin,
                $prompt,
                $delivery,
                $collector,
            );
        } catch (TurnBrokenOff $broken) {
            $this->commands->dispatch(
                new CutOffDriverRunCommand($origin->actorId, $origin->runId, $collector->contextPercent),
            );

            throw $broken;
        } catch (Throwable $failure) {
            $this->endRun($origin, $collector);

            throw $failure;
        }

        $this->endRun($origin, $collector);

        return $isStarted;
    }

    /**
     * Has the driver work on the prompt, and keeps what the turn left behind.
     *
     * @param  Actor  $agent
     * @param  LaunchableDriver  $driver
     * @param  DriverStartOptions  $start
     * @param  SessionSettings  $settings
     * @param  RunOrigin  $origin
     * @param  string  $prompt
     * @param  PromptDelivery  $delivery  told when the driver took the prompt
     * @param  TurnCollector  $collector
     * @return bool false when the new image could not start the conversation, and nobody stopped the turn meanwhile
     *
     * @throws TurnBrokenOff when the driver was gone before its turn ended
     */
    private function playTurn(
        Actor $agent,
        LaunchableDriver $driver,
        DriverStartOptions $start,
        SessionSettings $settings,
        RunOrigin $origin,
        string $prompt,
        PromptDelivery $delivery,
        TurnCollector $collector,
    ): bool {
        foreach ($this->startedDriver($driver, $start, $collector) as $running) {
            $sessionId = $this->runDriver($running, $origin, $prompt, $delivery, $collector);

            // A conversation that moved to a new image stays in its old one until a turn there was completed.
            $isProven = ! $start->isMovingSession || $collector->hasCompleted();

            foreach ($sessionId->filter(static fn (): bool => $isProven) as $usedId) {
                $this->recordSession($agent, $settings, $usedId, $origin->runId);
            }

            $this->closeTurn($origin, $collector, $sessionId);

            return true;
        }

        $run = DriverRun::query()->findOrFail($origin->runId);

        return ! $run->isActive();
    }

    /**
     * The driver once it runs; none for a conversation the new image could not start, which goes on in its old one.
     *
     * @param  LaunchableDriver  $driver
     * @param  DriverStartOptions  $start
     * @param  TurnCollector  $collector
     * @return Option<RunningDriver>
     */
    private function startedDriver(
        LaunchableDriver $driver,
        DriverStartOptions $start,
        TurnCollector $collector,
    ): Option {
        try {
            return new Some($this->startDriver($driver, $start, $collector));
        } catch (Throwable $failure) {
            if (! $start->isMovingSession) {
                throw $failure;
            }

            report($failure);

            return None::create();
        }
    }

    /**
     * Gives the collector what the ended turn left behind, and takes back its texts when it ended without a reply.
     *
     * @param  RunOrigin  $origin
     * @param  TurnCollector  $collector
     * @param  Option<string>  $sessionId  none when the driver never got the prompt
     *
     * @throws TurnBrokenOff when the driver was gone before its turn ended
     * @throws TurnFailed when the driver ended the turn as failed, and nobody stopped it
     */
    private function closeTurn(RunOrigin $origin, TurnCollector $collector, Option $sessionId = new None()): void
    {
        $endedRun = DriverRun::query()->findOrFail($origin->runId);

        if ($sessionId->isDefined() && $this->isBrokenOff($endedRun, $collector)) {
            throw TurnBrokenOff::inRun($origin);
        }

        if ($endedRun->isActive() && $collector->hasFailed()) {
            throw new TurnFailed($origin, $collector->finalWords());
        }

        $collector->refusedStopTexts = $endedRun->textsOfRefusedStops();
        $collector->hasJustReplied = $endedRun->hasJustAnswered();
        $collector->lengthsInMessages = $this->texts->lengthsInMessagesOf($origin);

        if ($collector->endedWithoutReply()) {
            $this->texts->withdraw($origin);
        }
    }

    /**
     * Ends the run of the turn.
     */
    private function endRun(RunOrigin $origin, TurnCollector $collector): void
    {
        $this->commands->dispatch(new EndDriverRunCommand($origin->runId, $collector->contextPercent));
    }

    /**
     * Whether the active run ended before the driver reported how its turn finished.
     */
    private function isBrokenOff(DriverRun $run, TurnCollector $collector): bool
    {
        return $run->isActive() && ! $collector->hasEnded;
    }

    /**
     * Starts the driver and verifies the returned conversation id before sending a prompt on a new image.
     */
    private function startDriver(
        LaunchableDriver $driver,
        DriverStartOptions $start,
        TurnCollector $collector,
    ): RunningDriver {
        $running = $driver->start($start, $collector);

        foreach ($start->resumedSessionId as $resumedId) {
            if ($running->sessionId() !== $resumedId) {
                $running->stop();

                throw SessionNotResumed::byDriver();
            }
        }

        return $running;
    }

    /**
     * Runs the driver on the prompt until it stops, and gives the session it ran in; none, without sending the
     * prompt, when a stop was requested or the run was ended while the driver started, as deleting its agent does.
     *
     * @param  RunningDriver  $run
     * @param  RunOrigin  $origin
     * @param  string  $prompt
     * @param  PromptDelivery  $delivery  told when the driver took the prompt
     * @param  TurnCollector  $collector
     * @return Option<string>
     *
     * @throws TurnBrokenOff when an error ends the turn after the driver took the prompt
     */
    private function runDriver(
        RunningDriver $run,
        RunOrigin $origin,
        string $prompt,
        PromptDelivery $delivery,
        TurnCollector $collector,
    ): Option {
        $opened = DriverRun::query()->findOrFail($origin->runId);

        if (! $opened->isActive()) {
            $run->stop();

            return None::create();
        }

        try {
            $run->send($prompt, $delivery->alsoTakenBy($collector->takePrompt(...)));
        } catch (Throwable $error) {
            if ($collector->isInTurn()) {
                throw TurnBrokenOff::by($origin, $error);
            }

            throw $error;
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
        $accountId = $settings->accountId;
        $command = new RecordAgentSessionCommand($agentId, $settings->driver, $sessionId, $runId, $accountId);

        $this->commands->dispatch($command);
    }

    /**
     * Adds the tokens the turn used to its account's week; a turn the driver reported none for adds nothing.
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
     * Stores what the driver reported in the turn of its account's subscription; a turn without a report stores nothing.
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
}
