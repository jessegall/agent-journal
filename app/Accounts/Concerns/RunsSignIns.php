<?php

declare(strict_types=1);

namespace App\Accounts\Concerns;

use App\Accounts\Enums\SignInStatus;
use App\Accounts\Exceptions\SignInRefused;
use App\Accounts\Models\Account;
use App\Accounts\Models\SignInAttempt;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\Mount;
use App\Drivers\Contracts\ContainerSignIn;
use App\Drivers\Contracts\PastedSignIn;
use App\Drivers\Contracts\SignInProtocol;
use App\Drivers\Dtos\SignInChallenge;
use App\Resolvers\Accounts\AccountResolver;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Files\Dtos\Depth;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Permission;
use App\Support\Files\Enums\RootFolder;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * Runs a sign-in: its login container, the reply typed in or pasted, its watch, and its end or the account it signs
 * in. The sign-in handlers use it, and AccountSignInService for the jobs and the schedule.
 */
trait RunsSignIns
{
    /**
     * Where a sign-in's own folders live, under the accounts volume.
     */
    private const string SIGN_INS = 'sign-ins';

    private const string ATTEMPT_LABEL = 'journal.sign-in-attempt';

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
        $attempt = SignInAttemptResolver::one($attemptId)->resolve();

        $hasExpired = $attempt->hasExpired(CarbonImmutable::now());
        $isPastStart = ! $attempt->isLive() || $attempt->container_id !== null || $hasExpired;

        if ($isPastStart) {
            return null;
        }

        $protocol = $this->drivers->signInProtocolOf($attempt->driver, $attempt->method);

        if (! $this->isContainerSignIn($protocol)) {
            return null;
        }

        return $this->startLogin($attempt, $protocol);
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

        if ($attempt->cleaned_at === null) {
            $this->clearUp($attempt);
            $attempt->recordCleanup();
        }

        $needsNoPruning = $attempt->credentials_pruned_at !== null || $this->holdsCredentials($attempt);

        if ($needsNoPruning) {
            return;
        }

        $this->logins->discardGeneration($attempt->id);
        $attempt->recordCredentialsPruned();
    }

    private function holdsCredentials(SignInAttempt $attempt): bool
    {
        $accountId = $attempt->result_account_id;

        return $accountId !== null && (AccountResolver::isKept($accountId)->resolve()
            || AgentSessionResolver::hasRunningOnAccount($accountId)->resolve());
    }

    /**
     * Takes what the user gave a waiting sign-in: a pasted secret signs the account in at once; a code goes to the
     * driver's login, which goes on by itself.
     *
     * @throws SignInRefused
     */
    public function submitSignIn(SignInAttempt $attempt, #[SensitiveParameter] string $reply): void
    {
        $protocol = $this->drivers->signInProtocolOf($attempt->driver, $attempt->method);

        if ($attempt->hasExpired(CarbonImmutable::now())) {
            throw SignInRefused::notWaiting($attempt->id);
        }

        $attempt->takeReply();

        if ($this->isPastedSignIn($protocol)) {
            $this->logins->stage($attempt->id, $protocol->loginFilesOf($reply));
            $this->publish($attempt);

            return;
        }

        $this->files->write($this->replyFolder($attempt)->child('code'), $reply, Permission::Shared);
    }

    /**
     * Ends a sign-in the user gave up, and its container with it.
     */
    public function cancelSignIn(SignInAttempt $attempt): void
    {
        $this->end($attempt, SignInStatus::Cancelled, 'The sign-in was cancelled.');
    }

    /**
     * Looks at a sign-in once: starts its login, shows its challenge, and ends it when its login exited or its time
     * ran out; answers whether it still needs watching.
     */
    public function watchSignIn(SignInAttempt $attempt, string|null $startedContainer = null): bool
    {
        if (! $attempt->isLive()) {
            return false;
        }

        if ($attempt->hasExpired(CarbonImmutable::now())) {
            $this->end($attempt, SignInStatus::Expired, 'The sign-in took too long.');

            return false;
        }

        $protocol = $this->drivers->signInProtocolOf($attempt->driver, $attempt->method);

        if (! $this->isContainerSignIn($protocol)) {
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

    private function startLogin(SignInAttempt $attempt, ContainerSignIn $protocol): string
    {
        $containerName = $this->containerName($attempt);
        $existing = $this->docker->inspectNamed($containerName);

        if ($existing !== null) {
            $isForeignContainer = ! $existing->hasLabel(
                self::ATTEMPT_LABEL,
                $attempt->id,
            ) || ! $existing->isAsStarted();

            if ($isForeignContainer) {
                throw SignInRefused::containerDoesNotMatch($attempt->id);
            }

            if ($existing->state->isCreatedOnly()) {
                $this->docker->startCreated($existing->id);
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

        return $this->docker->startContainer(new ContainerStart(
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

        $hasNoCleanLogin = ! $isClean || ! $this->files->exists($login);

        if ($hasNoCleanLogin) {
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
    }

    private function end(SignInAttempt $attempt, SignInStatus $status, string $reason): void
    {
        $attempt->end($status, $reason);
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
        if ($attempt->container_id !== null) {
            $this->docker->removeContainer($attempt->container_id);
        } elseif (! $attempt->method->isSecret()) {
            $found = $this->docker->inspectNamed($this->containerName($attempt));

            $isAttemptContainer = $found !== null && $found->hasLabel(self::ATTEMPT_LABEL, $attempt->id);

            if ($isAttemptContainer) {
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

    /**
     * @return list<string>
     */
    private function cleanupAttemptIds(): array
    {
        $ready = SignInAttemptResolver::cleanupIds()->resolve();
        $orphaned = SignInAttemptResolver::orphanedGenerationIds()->resolve();

        return [
            ...$ready,
            ...$orphaned,
        ];
    }

    private function watchContainer(SignInAttempt $attempt, ContainerSignIn $protocol, string $containerId): bool
    {
        $output = $this->docker->outputOf($containerId);
        $challenge = $protocol->challengeFrom($output);

        if ($this->hasNewChallenge($attempt, $challenge)) {
            $attempt->showChallenge($challenge->address, $challenge->code);
        }

        $exitCode = $this->docker->exitCodeOf($containerId);

        if ($exitCode === null) {
            $attempt->touch();

            return true;
        }

        $this->finish($attempt, $exitCode === 0, $output);

        return false;
    }

    /**
     * @phpstan-assert-if-true ContainerSignIn $protocol
     */
    private function isContainerSignIn(SignInProtocol $protocol): bool
    {
        return $protocol instanceof ContainerSignIn;
    }

    /**
     * @phpstan-assert-if-true PastedSignIn $protocol
     */
    private function isPastedSignIn(SignInProtocol $protocol): bool
    {
        return $protocol instanceof PastedSignIn;
    }

    /**
     * @phpstan-assert-if-true !=null $challenge
     */
    private function hasNewChallenge(SignInAttempt $attempt, SignInChallenge|null $challenge = null): bool
    {
        return $attempt->status === SignInStatus::Starting && $challenge !== null;
    }
}
