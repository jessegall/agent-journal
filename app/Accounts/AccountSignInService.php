<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Accounts\Enums\SignInMethod;
use App\Accounts\Enums\SignInStatus;
use App\Accounts\Exceptions\SignInRefused;
use App\Accounts\Jobs\CleanSignIn;
use App\Accounts\Jobs\WatchSignIn;
use App\Accounts\Models\Account;
use App\Accounts\Models\SignInAttempt;
use App\Accounts\Routines\Actions\Data\CleanSignInAttempt;
use App\Accounts\Routines\Actions\HandleCleanSignInAttempt;
use App\Accounts\Routines\AgentUserPreparation;
use App\Accounts\Routines\SignInFolderService;
use App\Accounts\Routines\SignInObservation;
use App\Accounts\Routines\SignInWorkflow;
use App\Bus\AdvisoryLock;
use App\Drivers\Contracts\PastedSignIn;
use App\Drivers\Contracts\SignInProtocol;
use App\Drivers\DriverKey;
use App\Drivers\DriverService;
use App\Resolvers\Accounts\AccountResolver;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Permission;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Bus\Dispatcher;
use PhpOption\Option;
use SensitiveParameter;

/**
 * Signs accounts in: a pasted secret is written as the driver's login at once; a login the driver runs itself goes in
 * a container of its image, shows its challenge on the page, takes back the user's code when it asks for one, and its
 * login file moves into the account's folder once it succeeded.
 */
final readonly class AccountSignInService
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SignInAttemptResolver $attempt,

        #[Resolver]
        private AccountResolver $account,

        #[Resolver]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,
        private AccountLoginService $logins,
        private FileService $files,
        private AgentUserPreparation $uid,
        private SignInWorkflow $workflow,
        private SignInAttemptLock $attemptLock,
        private SignInFolderService $folders,
        private HandleCleanSignInAttempt $cleaner,
        private Dispatcher $jobs,
        private AdvisoryLock $lock,

    ) {}

    /**
     * Starts a sign-in of the driver by the method, for the saved account or a new one; while the same sign-in still
     * runs, it is the one given back, so only one runs at a time.
     *
     * @throws SignInRefused
     */
    public function start(DriverKey $driverKey, SignInMethod $method, Account|null $account = null): SignInAttempt
    {
        $this->drivers->signInProtocolOf($driverKey, $method);
        $accountId = $account?->id;
        $lockName = $accountId === null ? "sign-in-new:{$driverKey}:{$method->value}" : "sign-in-account:{$accountId}";

        return $this->lock->lock($lockName, fn () => $this->openAttempt($driverKey, $method, $accountId));
    }

    private function openAttempt(DriverKey $driver, SignInMethod $method, string|null $accountId = null): SignInAttempt
    {
        $live = $this->liveAttempt($driver, $method, $accountId);

        if ($live->isDefined()) {
            $running = $live->get();

            if ($this->usesDifferentSignInMethod($running, $method)) {
                throw SignInRefused::anotherMethod($running->id);
            }

            return $running;
        }

        $attempt = SignInAttempt::create($driver, $method, $accountId, SignInStatus::Starting);
        $this->begin($attempt);

        return $attempt;
    }

    private function begin(SignInAttempt $attempt): void
    {
        if (! $this->workflow->isEnabled()) {
            return;
        }

        $this->uid->begin($attempt);
        $this->beginContainerRoutine($attempt);
    }

    private function beginContainerRoutine(SignInAttempt $attempt): void
    {
        if ($this->needsContainerRoutine($attempt)) {
            $this->workflow->begin($attempt);
        }
    }

    /**
     * @return Option<SignInAttempt>
     */
    private function liveAttempt(DriverKey $driver, SignInMethod $method, string|null $accountId = null): Option
    {
        if ($accountId === null) {
            return $this->attempt->liveFor($driver, $method, null)->optional()->resolve();
        }

        return $this->attempt->liveForAccount($accountId)->optional()->resolve();
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function withinAttempt(string $attemptId, Closure $work): mixed
    {
        return $this->attemptLock->within($attemptId, $work);
    }

    public function pollContainer(string $attemptId): void
    {
        $attempt = SignInAttemptResolver::one($attemptId)->resolve();

        if ($this->hasClosedAttempt($attempt)) {
            return;
        }

        if ($attempt->isPreparingVolume()) {
            $this->uid->poll($attempt);

            return;
        }

        $this->workflow->poll($attempt);
    }

    public function queuePending(): void
    {
        foreach ($this->attempt->watchIds()->resolve() as $attemptId) {
            $this->jobs->dispatch(new WatchSignIn($attemptId));
        }

        foreach ($this->cleanupAttemptIds() as $attemptId) {
            $this->jobs->dispatch(new CleanSignIn($attemptId));
        }
    }

    public function cleanup(string $attemptId): void
    {
        $this->withinAttempt($attemptId, fn () => $this->cleanTerminalAttempt($attemptId));
    }

    private function cleanTerminalAttempt(string $attemptId): void
    {
        $attempt = SignInAttemptResolver::one($attemptId)->resolve();

        if ($attempt->isLive()) {
            return;
        }

        if (! $this->ensureCleanup($attempt)) {
            return;
        }

        if ($this->shouldKeepCredentials($attempt)) {
            return;
        }

        $this->logins->discardGeneration($attempt->id);
        $attempt->recordCredentialsPruned();
    }

    private function ensureCleanup(SignInAttempt $attempt): bool
    {
        return $attempt->cleaned_at !== null || $this->finishCleanup($attempt);
    }

    private function finishCleanup(SignInAttempt $attempt): bool
    {
        if ($this->workflow->deferCleanup($attempt)) {
            $this->jobs->dispatch(new CleanSignIn($attempt->id)->delay(2));

            return false;
        }

        $this->clearUp($attempt);
        $attempt->recordCleanup();

        return true;
    }

    private function holdsCredentials(SignInAttempt $attempt): bool
    {
        $accountId = $attempt->result_account_id;

        return $accountId !== null && ($this->account->isKept($accountId)->resolve()
            || $this->session->hasRunningOnAccount($accountId)->resolve());
    }

    /**
     * Takes what the user gave a waiting sign-in: a pasted secret signs the account in at once; a code goes to the
     * driver's login, which goes on by itself.
     *
     * @throws SignInRefused
     */
    public function submit(SignInAttempt $attempt, #[SensitiveParameter] string $reply): void
    {
        $protocol = $this->drivers->signInProtocolOf($attempt->driver, $attempt->method);

        $this->assertCanSubmit($attempt);

        if ($this->isPastedSignIn($protocol)) {
            $this->stageSecret($attempt, $protocol, $reply);
            $this->publish($attempt);

            return;
        }

        $attempt->takeReply();
        $this->files->write($this->replyFolder($attempt)->child('code'), $reply, Permission::Shared);
    }

    private function assertCanSubmit(SignInAttempt $attempt): void
    {
        if ($this->hasClosedAttempt($attempt)) {
            throw SignInRefused::notWaiting($attempt->id);
        }

        if ($attempt->isPreparingSecret()) {
            throw SignInRefused::preparing($attempt->id);
        }
    }

    private function stageSecret(
        SignInAttempt $attempt,
        PastedSignIn $protocol,
        #[SensitiveParameter] string $reply,
    ): void {
        if ($attempt->volume_uid === null) {
            throw SignInRefused::preparing($attempt->id);
        }

        $attempt->takeReply();
        $files = $protocol->loginFilesOf($reply);

        $this->logins->stageForOwner($attempt->id, $files, $attempt->volume_uid);
    }

    /**
     * Ends a sign-in the user gave up, and its container with it.
     */
    public function cancel(SignInAttempt $attempt): void
    {
        $this->end($attempt, SignInStatus::Cancelled, 'The sign-in was cancelled.');
    }

    /**
     * Looks at a sign-in once: starts its login, shows its challenge, and ends it when its login exited or its time
     * ran out; answers whether it still needs watching.
     */
    public function watch(
        SignInAttempt $attempt,
        string|null $startedContainer = null,
        SignInObservation|null $observation = null,
    ): bool {
        if (! $attempt->isLive()) {
            return false;
        }

        if ($attempt->hasExpired(CarbonImmutable::now())) {
            $this->end($attempt, SignInStatus::Expired, 'The sign-in took too long.');

            return false;
        }

        return $this->watchRoutine($attempt, $startedContainer, $observation);
    }

    private function watchRoutine(
        SignInAttempt $attempt,
        string|null $startedContainer = null,
        SignInObservation|null $observation = null,
    ): bool {
        if ($attempt->isPreparingVolume()) {
            return $this->finishPreparation($attempt);
        }

        if ($attempt->container_run_id === null) {
            $this->begin($attempt);

            return $attempt->isPreparingVolume() || $attempt->container_run_id !== null;
        }

        if ($observation !== null) {
            return $this->recordObservation($attempt, $observation);
        }

        if ($this->workflow->hasFailed($attempt)) {
            $attempt->failContainer();
            $this->jobs->dispatch(new CleanSignIn($attempt->id));

            return false;
        }

        if ($this->needsContainerBinding($startedContainer, $attempt)) {
            $attempt->runIn($startedContainer);
        }

        return true;
    }

    private function recordObservation(SignInAttempt $attempt, SignInObservation $observation): bool
    {
        if ($this->comesFromDifferentContainer($attempt, $observation)) {
            return false;
        }

        $challenge = $observation->challenge;

        if ($this->hasInitialChallenge($attempt, $challenge)) {
            $attempt->showChallenge($challenge->address, $challenge->code);
        }

        $attempt->observeContainer($observation->digest);

        if ($observation->exitCode === null) {
            return true;
        }

        if ($attempt->status === SignInStatus::Starting) {
            $attempt->readyToCheck();
        }

        $this->finish($attempt, $observation->exitCode === 0);

        return false;
    }

    private function finishPreparation(SignInAttempt $attempt): bool
    {
        $pending = $this->uid->finish($attempt);

        if ($attempt->status === SignInStatus::Failed) {
            $this->jobs->dispatch(new CleanSignIn($attempt->id));
        }

        if (! $pending) {
            $this->beginContainerRoutine($attempt);
        }

        return $pending;
    }

    /**
     * A login that exited cleanly and left the driver's login file signs the account in; anything else ends the
     * sign-in with the login's last words.
     */
    private function finish(SignInAttempt $attempt, bool $isClean): void
    {
        $driver = $this->drivers->containerDriver($attempt->driver);
        $login = $this->configFolder($attempt)->child(basename($driver->credentialsFile()));

        $owner = $attempt->volume_uid;

        if ($this->cannotPruneLogin($isClean, $owner, $login)) {
            $this->end($attempt, SignInStatus::Failed, 'The provider sign-in did not finish.');

            return;
        }

        $files = [$login->name() => $this->files->read($login)];

        $this->logins->stageForOwner($attempt->id, $files, $owner);
        $this->publish($attempt);
    }

    private function publish(SignInAttempt $attempt): void
    {
        $account = $this->accountFor($attempt);
        $account->publishLogin($attempt->method, $attempt->id);
        $attempt->complete($account->id);
        $this->jobs->dispatch(new CleanSignIn($attempt->id));
    }

    private function end(SignInAttempt $attempt, SignInStatus $status, string $reason): void
    {
        $attempt->end($status, $reason);
        $this->jobs->dispatch(new CleanSignIn($attempt->id));
    }

    /**
     * The saved account a sign-in again is for, signed in by its method now; or a new account named after the method.
     */
    private function accountFor(SignInAttempt $attempt): Account
    {
        if ($attempt->account_id !== null) {
            return AccountResolver::one($attempt->account_id)->locked()->resolve();
        }

        $label = $attempt->method->accountNameFor($this->drivers->containerDriver($attempt->driver)->label());

        return Account::create($attempt->driver, $label, $attempt->method);
    }

    /**
     * Removes the sign-in's container and its folders; a sign-in that never ran has neither.
     */
    private function clearUp(SignInAttempt $attempt): void
    {
        if ($attempt->container_run_id !== null) {
            $action = CleanSignInAttempt::fromAttempt($attempt);
            $this->cleaner->cleanTerminal($action);

            return;
        }

        $this->folders->remove($attempt);
    }

    private function configFolder(SignInAttempt $attempt): FilePath
    {
        return $this->folders->configuration($attempt);
    }

    private function replyFolder(SignInAttempt $attempt): FilePath
    {
        return $this->folders->replies($attempt);
    }

    /** @return list<string> */
    private function cleanupAttemptIds(): array
    {
        $ready = $this->attempt->cleanupIds()->resolve();
        $orphaned = $this->attempt->orphanedGenerationIds()->resolve();

        return [
            ...$ready,
            ...$orphaned,
        ];
    }

    /** @phpstan-assert-if-true PastedSignIn $protocol */
    private function isPastedSignIn(SignInProtocol $protocol): bool
    {
        return $protocol instanceof PastedSignIn;
    }

    private function usesDifferentSignInMethod(
        \App\Accounts\Models\SignInAttempt $running,
        \App\Accounts\Enums\SignInMethod $method,
    ): bool
    {
        return $running->method !== $method;
    }

    private function comesFromDifferentContainer(
        \App\Accounts\Models\SignInAttempt $attempt,
        \App\Accounts\Routines\SignInObservation $observation,
    ): bool
    {
        return $attempt->container_id !== $observation->containerId;
    }

    private function needsContainerRoutine(\App\Accounts\Models\SignInAttempt $attempt): bool
    {
        return ! $attempt->method->isSecret() && $attempt->volume_uid !== null && $attempt->container_run_id === null;
    }

    private function hasClosedAttempt(\App\Accounts\Models\SignInAttempt $attempt): bool
    {
        return ! $attempt->isLive() || $attempt->hasExpired(CarbonImmutable::now());
    }

    private function shouldKeepCredentials(\App\Accounts\Models\SignInAttempt $attempt): bool
    {
        return $attempt->credentials_pruned_at !== null || $this->holdsCredentials($attempt);
    }

    /** @phpstan-assert-if-true !=null $startedContainer */
    private function needsContainerBinding(
        string|null $startedContainer,
        \App\Accounts\Models\SignInAttempt $attempt,
    ): bool
    {
        return $startedContainer !== null && $attempt->container_id === null;
    }

    /** @phpstan-assert-if-true !=null $challenge */
    private function hasInitialChallenge(
        \App\Accounts\Models\SignInAttempt $attempt,
        \App\Drivers\Dtos\SignInChallenge|null $challenge = null,
    ): bool
    {
        return $attempt->status === SignInStatus::Starting && $challenge !== null;
    }

    /** @phpstan-assert-if-false !=null $owner */
    private function cannotPruneLogin(bool $isClean, int|null $owner, \App\Support\Files\Dtos\FilePath $login): bool
    {
        return ! $isClean || $owner === null || ! $this->files->exists($login);
    }
}
