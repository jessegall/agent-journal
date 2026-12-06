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
use App\Accounts\Routines\AgentUserPreparation;
use App\Bus\AdvisoryLock;
use App\Docker\ContainerStarter;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\Container;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\Mount;
use App\Drivers\AgentImageService;
use App\Drivers\Contracts\ContainerSignIn;
use App\Drivers\Contracts\PastedSignIn;
use App\Drivers\DriverKey;
use App\Drivers\DriverService;
use App\Resolvers\Accounts\AccountResolver;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\Depth;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Permission;
use App\Support\Files\Enums\RootFolder;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Str;
use PhpOption\Option;
use SensitiveParameter;

/**
 * Signs accounts in: a pasted secret is written as the driver's login at once; a login the driver runs itself goes in
 * a container of its image, shows its challenge on the page, takes back the user's code when it asks for one, and its
 * login file moves into the account's folder once it succeeded.
 */
final readonly class AccountSignInService
{
    /**
     * Where a sign-in's own folders live, under the accounts volume.
     */
    private const string SIGN_INS = 'sign-ins';

    private const string ATTEMPT_LABEL = 'journal.sign-in-attempt';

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
        private AgentImageService $images,
        private DockerApi $docker,
        private ContainerStarter $starter,
        private FileService $files,
        private AgentUserService $agentUser,
        private AgentUserPreparation $uid,
        private Dispatcher $jobs,
        private AdvisoryLock $lock,
        #[Config('journal.accounts.root')]
        private string $accounts,

    ) {}

    /**
     * Starts a sign-in of the driver by the method, for the saved account or a new one; while the same sign-in still
     * runs, it is the one given back, so only one runs at a time.
     *
     * @throws SignInRefused
     */
    public function start(DriverKey $driverKey, SignInMethod $method, Account|null $account): SignInAttempt
    {
        $this->drivers->signInProtocolOf($driverKey, $method);
        $accountId = $account?->id;
        $lockName = $accountId === null ? "sign-in-new:{$driverKey}:{$method->value}" : "sign-in-account:{$accountId}";

        return $this->lock->lock($lockName, fn () => $this->openAttempt($driverKey, $method, $accountId));
    }

    private function openAttempt(DriverKey $driver, SignInMethod $method, string|null $accountId): SignInAttempt
    {
        $live = $this->liveAttempt($driver, $method, $accountId);

        if ($live->isDefined()) {
            $running = $live->get();

            if ($running->method !== $method) {
                throw SignInRefused::anotherMethod($running->id);
            }

            return $running;
        }

        $initial = $method->isSecret() && ! $this->uid->isEnabled() ? SignInStatus::Waiting : SignInStatus::Starting;
        $attempt = SignInAttempt::create($driver, $method, $accountId, $initial);
        $this->begin($attempt);

        return $attempt;
    }

    private function begin(SignInAttempt $attempt): void
    {
        if ($attempt->isPreparingSecret()) {
            $this->uid->begin($attempt);
        } elseif (! $attempt->method->isSecret()) {
            $this->jobs->dispatch(new WatchSignIn($attempt->id));
        }
    }

    /**
     * @return Option<SignInAttempt>
     */
    private function liveAttempt(DriverKey $driver, SignInMethod $method, string|null $accountId): Option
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
        return $this->lock->lock("sign-in-attempt:{$attemptId}", $work);
    }

    public function prepareContainer(string $attemptId): string|null
    {
        $attempt = $this->attempt->one($attemptId)->resolve();

        if (! $attempt->isLive() || $attempt->container_id !== null || $attempt->hasExpired(CarbonImmutable::now())) {
            return null;
        }

        if ($attempt->isPreparingSecret()) {
            $this->uid->poll($attempt);

            return null;
        }

        return $this->prepareLogin($attempt);
    }

    private function prepareLogin(SignInAttempt $attempt): string|null
    {
        $protocol = $this->drivers->signInProtocolOf($attempt->driver, $attempt->method);

        if (! $protocol instanceof ContainerSignIn) {
            return null;
        }

        return $this->startLogin($attempt, $protocol);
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
        $attempt = $this->attempt->one($attemptId)->resolve();

        if ($attempt->isLive()) {
            return;
        }

        if ($attempt->cleaned_at === null) {
            $this->clearUp($attempt);
            $attempt->recordCleanup();
        }

        if ($attempt->credentials_pruned_at !== null || $this->holdsCredentials($attempt)) {
            return;
        }

        $this->logins->discardGeneration($attempt->id);
        $attempt->recordCredentialsPruned();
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

        if ($protocol instanceof PastedSignIn) {
            $this->stageSecret($attempt, $protocol, $reply);
            $this->publish($attempt);

            return;
        }

        $attempt->takeReply();
        $this->files->write($this->replyFolder($attempt)->child('code'), $reply, Permission::Shared);
    }

    private function assertCanSubmit(SignInAttempt $attempt): void
    {
        if (! $attempt->isLive() || $attempt->hasExpired(CarbonImmutable::now())) {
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
        if ($this->uid->isEnabled() && $attempt->volume_uid === null) {
            throw SignInRefused::preparing($attempt->id);
        }

        $attempt->takeReply();
        $files = $protocol->loginFilesOf($reply);

        if ($attempt->volume_uid === null) {
            $this->logins->stage($attempt->id, $files);

            return;
        }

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
    public function watch(SignInAttempt $attempt, string|null $startedContainer): bool
    {
        if (! $attempt->isLive()) {
            return false;
        }

        if ($attempt->hasExpired(CarbonImmutable::now())) {
            $this->end($attempt, SignInStatus::Expired, 'The sign-in took too long.');

            return false;
        }

        if ($attempt->isPreparingSecret()) {
            return $this->finishPreparation($attempt);
        }

        $protocol = $this->drivers->signInProtocolOf($attempt->driver, $attempt->method);

        if (! $protocol instanceof ContainerSignIn) {
            return false;
        }

        $containerId = $attempt->container_id;

        if ($containerId === null) {
            if ($startedContainer !== null) {
                $attempt->runIn($startedContainer);
            }

            return true;
        }

        return $this->watchContainer($attempt, $protocol, $containerId);
    }

    private function finishPreparation(SignInAttempt $attempt): bool
    {
        $pending = $this->uid->finish($attempt);

        if ($attempt->status === SignInStatus::Failed) {
            $this->jobs->dispatch(new CleanSignIn($attempt->id));
        }

        return $pending;
    }

    private function startLogin(SignInAttempt $attempt, ContainerSignIn $protocol): string
    {
        $containerName = $this->containerName($attempt);
        $existing = $this->docker->findContainer($containerName);

        if ($existing !== null) {
            if (! $existing->hasLabel(self::ATTEMPT_LABEL, $attempt->id) || ! $existing->isAsStarted()) {
                throw SignInRefused::containerDoesNotMatch($attempt->id);
            }

            if ($existing->state->isCreatedOnly()) {
                $this->docker->startContainer($existing->id);
            }

            return $existing->id;
        }

        $driver = $this->drivers->containerDriver($attempt->driver);
        $config = $this->configFolder($attempt);
        $replies = $this->replyFolder($attempt);
        // Made exactly so even when an earlier version left it private, as the daemon passes through it to mount.
        $this->files->makeFolder(FilePath::in(RootFolder::Accounts, self::SIGN_INS), Permission::PassThrough);
        $this->files->makeFolder($config, Permission::OwnerOnly);
        $this->files->changeOwner($config, $this->agentUser->onVolume());
        $this->files->makeFolder($replies, Permission::Shared);

        $imageName = $driver->name();

        if (! $this->docker->hasImage($imageName)) {
            $image = $this->images->prepare($driver);
            $this->docker->buildImage($image);
        }

        return $this->starter->start(new ContainerStart(
            $imageName,
            $containerName,
            $protocol->command(),
            [],
            [],
            [
                new Mount($this->hostPathOf($config), $protocol->configFolder(), false),
                new Mount($this->hostPathOf($replies), dirname(ContainerSignIn::REPLY_FILE), true),
            ],
            labels: [self::ATTEMPT_LABEL => $attempt->id],
        ))->id;
    }

    /**
     * A login that exited cleanly and left the driver's login file signs the account in; anything else ends the
     * sign-in with the login's last words.
     */
    private function finish(SignInAttempt $attempt, bool $isClean, string $output): void
    {
        $driver = $this->drivers->containerDriver($attempt->driver);
        $login = $this->configFolder($attempt)->child(basename($driver->credentialsFile()));

        if (! $isClean || ! $this->files->exists($login)) {
            $this->end($attempt, SignInStatus::Failed, $this->lastLineOf($output));

            return;
        }

        $this->logins->stage($attempt->id, [$login->name() => $this->files->read($login)]);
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
            return $this->account->ofId($attempt->account_id)->locked()->one()->resolve();
        }

        $label = $attempt->method->accountNameFor($this->drivers->containerDriver($attempt->driver)->label());

        return Account::create($attempt->driver, $label, $attempt->method);
    }

    /**
     * Removes the sign-in's container and its folders; a sign-in that never ran has neither.
     */
    private function clearUp(SignInAttempt $attempt): void
    {
        if ($attempt->container_id !== null) {
            $this->docker->removeContainer($attempt->container_id);
        } elseif (! $attempt->method->isSecret()) {
            $found = $this->docker->findContainer($this->containerName($attempt));

            if ($found !== null && $found->hasLabel(self::ATTEMPT_LABEL, $attempt->id)) {
                $this->docker->removeContainer($found->id);
            }
        }

        $folder = FilePath::in(RootFolder::Accounts, self::SIGN_INS."/{$attempt->id}");
        $this->files->deleteFolder($folder, Depth::levels(8));
    }

    private function containerName(SignInAttempt $attempt): string
    {
        return 'journal-sign-in-'.Str::lower($attempt->id);
    }

    private function configFolder(SignInAttempt $attempt): FilePath
    {
        return FilePath::in(RootFolder::Accounts, self::SIGN_INS."/{$attempt->id}/config");
    }

    private function replyFolder(SignInAttempt $attempt): FilePath
    {
        return FilePath::in(RootFolder::Accounts, self::SIGN_INS."/{$attempt->id}/answer");
    }

    /**
     * The folder's path as the agent daemon mounts it: the accounts volume sits at the same path there.
     */
    private function hostPathOf(FilePath $folder): string
    {
        return "{$this->accounts}/{$folder->relative}";
    }

    private function lastLineOf(string $output): string
    {
        $plain = (string) preg_replace('/\x1b\[[0-9;]*m/', '', $output);
        $lines = array_filter(array_map('trim', preg_split('/\R/', $plain) ?: []));

        return mb_substr((string) (end($lines) ?: 'The sign-in ended without signing in.'), 0, 500);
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

    private function watchContainer(SignInAttempt $attempt, ContainerSignIn $protocol, string $containerId): bool
    {
        $output = $this->docker->containerLogs($containerId);
        $challenge = $protocol->challengeFrom($output);

        if ($attempt->status === SignInStatus::Starting && $challenge !== null) {
            $attempt->showChallenge($challenge->address, $challenge->code);
        }

        $exitCode = $this->docker->inspectContainer($containerId)->state->endedExitCode();

        if ($exitCode->isEmpty()) {
            $attempt->touch();

            return true;
        }

        $this->finish($attempt, $exitCode->get() === 0, $output);

        return false;
    }
}
