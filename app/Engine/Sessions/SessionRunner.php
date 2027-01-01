<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Commands\RecordAccountUsage\RecordAccountUsageCommand;
use App\Engine\Drivers\Accounts\Commands\RecordUsageLimits\RecordUsageLimitsCommand;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Data\RecordAccountUsageData;
use App\Engine\Drivers\Accounts\Data\RecordUsageLimitsData;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\AgentImageResolver;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Drivers\Accounts\Commands\RecordRefusedSignIn\RecordRefusedSignInCommand;
use App\Engine\Drivers\Contracts\LaunchableDriver;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\Enums\ImageResumeBlock;
use App\Engine\Drivers\Exceptions\DriverStartRefused;
use App\Engine\Drivers\Exceptions\ProviderBusy;
use App\Engine\Drivers\Exceptions\SessionNotResumed;
use App\Engine\Drivers\Exceptions\SignInRefusedByDriver;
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
use App\Engine\Sessions\Dto\EndedTurn;
use App\Engine\Sessions\Dto\PlayedTurn;
use App\Engine\Sessions\Dto\RequestedTurn;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Enums\TurnEnding;
use App\Engine\Sessions\Exceptions\TurnBrokenOff;
use App\Engine\Sessions\Exceptions\TurnFailed;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use App\Engine\Settings\Contracts\Settings;
use Illuminate\Support\Str;
use Override;
use Psr\Log\LoggerInterface;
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
        private Settings $journalSettings,
        private LoginFileWriter $logins,
        private LoggerInterface $log,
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
        return $this->collectTurn(new RequestedTurn($agent, $settings, $prompt, $delivery))->turnReply();
    }

    /**
     * Collects the requested turn in the agent's conversation, which is brought to the account of the turn first. When the
     * driver refuses it all the same, every driver still open is ended, it is looked for once more, and the turn begins a
     * new one when it is nowhere.
     */
    private function collectTurn(RequestedTurn $turn): TurnCollector
    {
        $this->launchableDriverOf($turn->settings);

        $accountId = $turn->settings->accountId;

        $session = AgentSession::query()
            ->forActor($turn->agent)
            ->onDriver($turn->settings->driver)
            ->option()
            ->filter(fn (AgentSession $session): bool => $this->sessions->bring($session->asResource(), $accountId));

        try {
            return $this->collectTurnIn($turn, $session);
        } catch (SessionNotResumed $refusal) {
            $refused = $session->getOrThrow($refusal);

            // A driver that is still open may hold the conversation, which refuses every other one.
            $this->launcher->endOpenDrivers($turn->agent->actorId());

            $isFound = $this->sessions->fetch($refused->asResource(), $accountId);
            $found = $session->filter(static fn (): bool => $isFound);

            return $this->collectTurnIn($turn, $found);
        }
    }

    /**
     * Collects the requested turn in the session, returning to the previous image if starting on the new one refused the
     * conversation.
     *
     * @param  RequestedTurn  $turn
     * @param  Option<AgentSession>  $session
     * @return TurnCollector
     *
     * @throws SessionNotResumed when the driver does not take up the conversation of the session
     */
    private function collectTurnIn(RequestedTurn $turn, Option $session = new None()): TurnCollector
    {
        $folder = $this->installer->folderInUseOf($turn->agent);
        $start = $this->imagedStartOf($turn, $session)->withInstructions($folder);
        $previous = $this->previousImageOf($start, $session);
        $collector = new TurnCollector($start->compactWindow, $turn->delivery->patience);

        if ($previous->isDefined()) {
            $start = $start->movingSession();
        }

        try {
            if ($this->runTurn($turn, $start, $collector)->is(TurnEnding::RefusedByImage)) {
                $refused = $previous->get()->withResumeBlock(ImageResumeBlock::ResumeFailed);
                $restart = $this->driverStartFor($turn->agent, $turn->settings, $session);
                $fallback = $this->startOnImage($restart, $refused);
                $collector = new TurnCollector($start->compactWindow, $turn->delivery->patience);

                $this->runTurn($turn, $fallback->withInstructions($folder), $collector);
            }
        } finally {
            // A turn that failed used its tokens all the same, and often failed on a limit it reported.
            $this->recordUsage($turn->settings, $collector);
            $this->recordUsageLimits($turn->settings, $collector);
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
     * @param  RequestedTurn  $turn
     * @param  Option<AgentSession>  $session
     * @return DriverStartOptions
     *
     * @throws DriverStartRefused
     */
    private function imagedStartOf(RequestedTurn $turn, Option $session = new None()): DriverStartOptions
    {
        $start = $this->driverStartFor($turn->agent, $turn->settings, $session);

        $provider = $this->providers->ofDriver($turn->settings->driver);

        foreach ($this->launcher->driverImageFor($turn->agent, $provider, $session) as $receipt) {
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
            otherModels: $provider->models()->keysBesides($settings->model, $this->journalSettings),
        );
    }

    /**
     * Opens the driver run the turn's hooks and tools call with, kept by the hash of its token, with the receipt of the
     * image it runs on.
     *
     * @param  RequestedTurn  $turn
     * @param  string  $token
     * @param  Option<DriverImageData>  $driverImage
     * @return DriverRunResource
     */
    private function openDriverRun(
        RequestedTurn $turn,
        string $token,
        Option $driverImage = new None(),
    ): DriverRunResource {
        $settings = $turn->settings;

        $command = new CreateDriverRunCommand(
            $turn->agent->actorId(),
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
     * @param  RequestedTurn  $turn
     * @param  DriverStartOptions  $start
     * @param  TurnCollector  $collector
     * @return TurnEnding
     *
     * @throws TurnBrokenOff when the driver was gone before its turn ended
     */
    private function runTurn(RequestedTurn $turn, DriverStartOptions $start, TurnCollector $collector): TurnEnding
    {
        // The account may have changed while the image was made ready.
        $driver = $this->launchableDriverOf($turn->settings);
        $token = Str::random(self::TOKEN_LENGTH);
        $driverRun = $this->openDriverRun($turn, $token, $start->driverImage);
        $tokenEnvironment = new EnvironmentVariableBag()->with(DriverStartOptions::TOKEN_VARIABLE, $token);

        $tokenedStart = self::sizedStartOf($start)
            ->withEnvironment($this->gitIdentity->variablesFor($turn->settings->accountId))
            ->withEnvironment(self::gitServersOf($turn->settings))
            ->withEnvironment($tokenEnvironment);

        $origin = new RunOrigin($driverRun->id, $driverRun->actorId, $driverRun->subject);

        $receivers = $this->journal->extensions()->implementing(TurnTextReceiver::class)->make();

        $failedTools = new FailedToolRecorder($driverRun->id, $this->commands);
        $models = new RunModelRecorder($driverRun->id, $this->commands);

        $collector->openRun(
            $origin,
            [...$receivers, new RunTextKeeper($this->texts)],
            new Some($failedTools),
            new Some($models),
        );

        $signInDigest = $tokenedStart->accountId->flatMap($this->logins->lentDigestOf(...));
        $played = new PlayedTurn($turn, $tokenedStart, $origin, $collector, $signInDigest);

        try {
            $ending = $this->playTurn($played, $driver);
        } catch (TurnBrokenOff $broken) {
            $this->commands->dispatch(
                new CutOffDriverRunCommand($origin->actorId, $origin->runId, $collector->contextPercent),
            );

            throw $broken;
        } catch (SignInRefusedByDriver $refused) {
            // Recorded while the run is open, so its agent is moved to another account before it ends.
            $this->recordRefusedSignIn($tokenedStart->accountId, $signInDigest);

            $this->endRun($played, hasFailed: true);

            throw new TurnFailed($origin, words: new Some($refused->words), refusedAccountId: $tokenedStart->accountId);
        } catch (Throwable $failure) {
            $this->endRun($played, hasFailed: true);

            throw $failure;
        }

        $this->endRun($played);

        return $ending;
    }

    /**
     * Has the driver work on the prompt, and keeps what the turn left behind.
     *
     * @param  PlayedTurn  $turn
     * @param  LaunchableDriver  $driver
     * @return TurnEnding
     *
     * @throws TurnBrokenOff when the driver was gone before its turn ended
     * @throws SignInRefusedByDriver when the provider refused the sign-in before the turn began
     */
    private function playTurn(PlayedTurn $turn, LaunchableDriver $driver): TurnEnding
    {
        foreach ($this->startedDriver($turn, $driver) as $running) {
            $sessionId = $this->runDriver($turn, $running);

            // A conversation that moved to a new image stays in its old one until a turn there was completed.
            $isProven = ! $turn->start->isMovingSession || $turn->collector->hasCompleted();

            foreach ($sessionId->filter(static fn (): bool => $isProven) as $usedId) {
                $this->recordSession($turn, $usedId);
            }

            $this->closeTurn($turn, $sessionId);

            return TurnEnding::Finished;
        }

        $run = DriverRun::query()->findOrFail($turn->origin->runId);

        if (! $run->isActive()) {
            return TurnEnding::Finished;
        }

        return TurnEnding::RefusedByImage;
    }

    /**
     * The driver once it runs; none for a conversation the new image could not start, which goes on in its old one.
     *
     * @param  PlayedTurn  $turn
     * @param  LaunchableDriver  $driver
     * @return Option<RunningDriver>
     */
    private function startedDriver(PlayedTurn $turn, LaunchableDriver $driver): Option
    {
        try {
            return new Some($this->startDriver($turn, $driver));
        } catch (Throwable $failure) {
            if (! $turn->start->isMovingSession || $failure instanceof SignInRefusedByDriver) {
                throw $failure;
            }

            report($failure);

            return None::create();
        }
    }

    /**
     * Gives the collector what the ended turn left behind, and takes back its texts when it ended without a reply.
     *
     * @param  PlayedTurn  $turn
     * @param  Option<string>  $sessionId  none when the driver never got the prompt
     * @return void
     *
     * @throws TurnBrokenOff when the driver was gone before its turn ended
     * @throws TurnFailed when the driver ended the turn as failed, and nobody stopped it
     */
    private function closeTurn(PlayedTurn $turn, Option $sessionId = new None()): void
    {
        $collector = $turn->collector;
        $endedRun = DriverRun::query()->findOrFail($turn->origin->runId);

        if ($sessionId->isDefined() && $this->isBrokenOff($endedRun, $collector)) {
            throw TurnBrokenOff::inRun($turn->origin);
        }

        if ($endedRun->isActive() && $collector->hasFailed()) {
            $refusedAccountId = $turn->start->accountId->filter(static fn (): bool => $collector->isSignInRefused());

            $this->recordRefusedSignIn($refusedAccountId, $turn->signInDigest);

            throw new TurnFailed(
                $turn->origin,
                $collector->patience()->hasWorked(),
                $collector->finalWords(),
                $refusedAccountId,
            );
        }

        $ended = new EndedTurn(
            $endedRun->textsOfRefusedStops(),
            $endedRun->turn()->hasJustAnswered(),
            $this->texts->lengthsInMessagesOf($turn->origin),
        );

        $collector->close($ended);

        if ($collector->endedWithoutReply()) {
            $this->texts->withdraw($turn->origin);
        }
    }

    /**
     * Records that the provider refused the sign-in of the account; nothing for none.
     *
     * @param  Option<string>  $refusedAccountId
     * @param  Option<string>  $signInDigest
     * @return void
     */
    private function recordRefusedSignIn(
        Option $refusedAccountId = new None(),
        Option $signInDigest = new None(),
    ): void {
        foreach ($refusedAccountId as $accountId) {
            $this->commands->dispatch(new RecordRefusedSignInCommand($accountId, $signInDigest));
        }
    }

    /**
     * Ends the run of the turn.
     */
    private function endRun(PlayedTurn $turn, bool $hasFailed = false): void
    {
        $this->commands->dispatch(
            new EndDriverRunCommand($turn->origin->runId, $hasFailed, $turn->collector->contextPercent),
        );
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
    private function startDriver(PlayedTurn $turn, LaunchableDriver $driver): RunningDriver
    {
        try {
            $running = $driver->start($turn->start, $turn->collector);

            foreach ($turn->start->resumedSessionId as $resumedId) {
                if ($running->sessionId() !== $resumedId) {
                    $running->stop();

                    throw SessionNotResumed::byDriver();
                }
            }
        } catch (SessionNotResumed $refusal) {
            $this->logRefusedResume($turn, $refusal);

            throw $refusal;
        }

        return $running;
    }

    /**
     * Writes to the log why the driver did not take up the conversation, as a refusal is reported nowhere else.
     */
    private function logRefusedResume(PlayedTurn $turn, SessionNotResumed $refusal): void
    {
        $this->log->warning('A driver did not take up the earlier conversation.', [
            'actor' => $turn->request->actorId(),
            'driver' => $turn->request->settings->driver,
            'reason' => $refusal->driverWords()->getOrElse('The driver gave no reason.'),
        ]);
    }

    /**
     * Runs the driver on the prompt until it stops, and gives the session it ran in; none, without sending the
     * prompt, when a stop was requested or the run was ended while the driver started, as deleting its agent does.
     *
     * @param  PlayedTurn  $turn
     * @param  RunningDriver  $run
     * @return Option<string>
     *
     * @throws TurnBrokenOff when an error ends the turn after the driver took the prompt
     * @throws SignInRefusedByDriver when the provider refused the sign-in before the turn began
     */
    private function runDriver(PlayedTurn $turn, RunningDriver $run): Option
    {
        $collector = $turn->collector;
        $opened = DriverRun::query()->findOrFail($turn->origin->runId);

        if (! $opened->isActive()) {
            $run->stop();

            return None::create();
        }

        try {
            $run->send($turn->request->prompt, $turn->delivery());
        } catch (ProviderBusy $busy) {
            // A turn that did something already goes on as one that was cut off: it is never made anew.
            if ($busy->hasWorked) {
                throw TurnBrokenOff::by($turn->origin, $busy);
            }

            throw $busy;
        } catch (Throwable $error) {
            if ($collector->isInTurn()) {
                throw TurnBrokenOff::by($turn->origin, $error);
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
    private function recordSession(PlayedTurn $turn, string $sessionId): void
    {
        $settings = $turn->request->settings;

        $this->commands->dispatch(new RecordAgentSessionCommand(
            $turn->request->actorId(),
            $settings->driver,
            $sessionId,
            $turn->origin->runId,
            $settings->accountId,
        ));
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
