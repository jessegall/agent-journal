<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Concerns;

use App\Deprecated\Accounts\Dtos\SignInStep;
use App\Deprecated\Accounts\Enums\SignInStatus;
use App\Deprecated\Accounts\Exceptions\SignInRefused;
use App\Deprecated\Accounts\Models\SignInAttempt;
use App\Deprecated\Drivers\Contracts\ContainerSignIn;
use App\Deprecated\Drivers\Contracts\PastedSignIn;
use App\Deprecated\Drivers\Contracts\SignInProtocol;
use App\Deprecated\Drivers\Dtos\SignInChallenge;
use App\Deprecated\Resolvers\Accounts\AccountResolver;
use App\Deprecated\Resolvers\Accounts\SignInAttemptResolver;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Support\Files\Dtos\Depth;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\Permission;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Carbon\CarbonImmutable;
use SensitiveParameter;
use App\Deprecated\Accounts\Concerns\PreparesSignIns;

/**
 * Runs a sign-in: the reply typed in or pasted, its watch, its end or the account it signs in, and its cleanup. Only
 * the sign-in handlers use it, as it changes the attempt and its account.
 *
 * @deprecated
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
    public function submitSignIn(SignInAttempt $attempt, #[SensitiveParameter] string $reply): SignInStep
    {
        $protocol = $this->drivers->signInProtocolOf($attempt->driver, $attempt->method);

        if ($attempt->hasExpired(CarbonImmutable::now())) {
            throw SignInRefused::notWaiting($attempt->id);
        }

        $attempt->takeReply();

        if ($this->isPastedSignIn($protocol)) {
            $this->logins->stage($attempt->id, $protocol->loginFilesOf($reply));

            return SignInStep::published();
        }

        $this->files->write($this->replyFolder($attempt)->child('code'), $reply, Permission::Shared);

        return SignInStep::done();
    }

    /**
     * Ends a sign-in the user gave up, and its container with it.
     */
    public function cancelSignIn(): SignInStep
    {
        return SignInStep::ended(SignInStatus::Cancelled, 'The sign-in was cancelled.');
    }

    /**
     * Looks at a sign-in once: starts its login, shows its challenge, and ends it when its login exited or its time
     * ran out; answers what is left to do.
     */
    public function watchSignIn(SignInAttempt $attempt, string|null $startedContainer = null): SignInStep
    {
        if (! $attempt->isLive()) {
            return SignInStep::done();
        }

        if ($attempt->hasExpired(CarbonImmutable::now())) {
            return SignInStep::ended(SignInStatus::Expired, 'The sign-in took too long.');
        }

        $protocol = $this->drivers->signInProtocolOf($attempt->driver, $attempt->method);

        if (! $this->isContainerSignIn($protocol)) {
            return SignInStep::done();
        }

        $containerId = $attempt->container_id;

        if ($containerId === null) {
            if ($startedContainer !== null) {
                $attempt->runIn($startedContainer);
            }

            return SignInStep::watching();
        }

        return $this->watchContainer($attempt, $protocol, $containerId);
    }

    /**
     * A login that exited cleanly and left the driver's login file signs the account in; anything else ends the
     * sign-in with the login's last words.
     */
    private function finish(SignInAttempt $attempt, bool $isClean, string $output): SignInStep
    {
        $driver = $this->drivers->containerDriver($attempt->driver);
        $login = $this->configFolder($attempt)->child(basename($driver->credentialsFile()));

        $hasNoCleanLogin = ! $isClean || ! $this->files->exists($login);

        if ($hasNoCleanLogin) {
            return SignInStep::ended(SignInStatus::Failed, $this->lastLineOf($output));
        }

        $this->logins->stage($attempt->id, [$login->name() => $this->files->read($login)]);

        return SignInStep::published();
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

    private function watchContainer(SignInAttempt $attempt, ContainerSignIn $protocol, string $containerId): SignInStep
    {
        $output = $this->docker->outputOf($containerId);
        $challenge = $protocol->challengeFrom($output);

        if ($this->hasNewChallenge($attempt, $challenge)) {
            $attempt->showChallenge($challenge->address, $challenge->code);
        }

        $exitCode = $this->docker->exitCodeOf($containerId);

        if ($exitCode === null) {
            $attempt->touch();

            return SignInStep::watching();
        }

        return $this->finish($attempt, $exitCode === 0, $output);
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
