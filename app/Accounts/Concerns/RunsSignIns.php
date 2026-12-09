<?php

declare(strict_types=1);

namespace App\Accounts\Concerns;

use App\Accounts\Enums\SignInStatus;
use App\Accounts\Exceptions\SignInRefused;
use App\Accounts\Models\Account;
use App\Accounts\Models\SignInAttempt;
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
use SensitiveParameter;

/**
 * Runs a sign-in: the reply typed in or pasted, its watch, its end or the account it signs in, and its cleanup. Only
 * the sign-in handlers use it, as it changes the attempt and its account.
 */
trait RunsSignIns
{
    use PreparesSignIns;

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

    private function lastLineOf(string $output): string
    {
        $plain = (string) preg_replace('/\x1b\[[0-9;]*m/', '', $output);
        $lines = array_filter(array_map('trim', preg_split('/\R/', $plain) ?: []));

        return mb_substr((string) (end($lines) ?: 'The sign-in ended without signing in.'), 0, 500);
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
