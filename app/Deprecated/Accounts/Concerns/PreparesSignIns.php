<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Concerns;

use App\Deprecated\Accounts\Exceptions\SignInRefused;
use App\Deprecated\Accounts\Models\SignInAttempt;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\Mount;
use App\Deprecated\Drivers\Contracts\ContainerSignIn;
use App\Deprecated\Drivers\Contracts\SignInProtocol;
use App\Deprecated\Resolvers\Accounts\SignInAttemptResolver;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\Permission;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Str;

/**
 * Prepares a sign-in without changing it: the lock it runs under, its login container and its folders, and the
 * attempts due a cleanup. RunsSignIns uses it, and AccountSignInService for the jobs and the schedule.
 *
 * @deprecated
 */
trait PreparesSignIns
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

    /**
     * @phpstan-assert-if-true ContainerSignIn $protocol
     */
    private function isContainerSignIn(SignInProtocol $protocol): bool
    {
        return $protocol instanceof ContainerSignIn;
    }
}
