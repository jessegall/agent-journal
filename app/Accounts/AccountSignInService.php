<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Accounts\Enums\SignInMethod;
use App\Accounts\Enums\SignInStatus;
use App\Accounts\Exceptions\SignInRefused;
use App\Accounts\Jobs\WatchSignIn;
use App\Accounts\Models\Account;
use App\Accounts\Models\SignInAttempt;
use App\Docker\Contracts\DockerService as Docker;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\Mount;
use App\Drivers\AgentImageService;
use App\Drivers\Contracts\ContainerSignIn;
use App\Drivers\Contracts\PastedSignIn;
use App\Drivers\DriverService;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Dtos\Depth;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Permissions;
use App\Support\Files\Enums\Place;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Str;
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

    public function __construct(
        private DriverService $drivers,
        private AccountLoginService $logins,
        private AgentImageService $images,
        private Docker $docker,
        private Files $files,
        private AgentUserService $agentUser,
        private Dispatcher $jobs,
        #[Config('journal.accounts.root')]
        private string $accounts,
    ) {}

    /**
     * Starts a sign-in of the driver by the method, for the saved account or a new one; while the same sign-in still
     * runs, it is the one given back, so only one runs at a time.
     *
     * @throws SignInRefused
     */
    public function start(string $driverKey, SignInMethod $method, Account|null $account): SignInAttempt
    {
        $protocol = $this->drivers->signInProtocolOf($driverKey, $method);
        $running = SignInAttempt::findLiveFor($driverKey, $method, $account?->id);

        if ($running !== null) {
            return $running;
        }

        $attempt = SignInAttempt::create($driverKey, $method, $account?->id);

        if ($protocol instanceof ContainerSignIn) {
            $this->jobs->dispatch(new WatchSignIn($attempt->id));
        }

        return $attempt;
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
        $attempt->takeReply();

        if ($protocol instanceof PastedSignIn) {
            $account = $this->accountFor($attempt);
            $this->logins->write($account->id, $protocol, $reply);
            $attempt->complete($account->id);

            return;
        }

        $this->files->write($this->replyFolder($attempt)->child('code'), $reply, Permissions::Shared);
    }

    /**
     * Ends a sign-in the user gave up, and its container with it.
     */
    public function cancel(SignInAttempt $attempt): void
    {
        $this->clearUp($attempt);
        $attempt->end(SignInStatus::Cancelled, 'The sign-in was cancelled.');
    }

    /**
     * Looks at a sign-in once: starts its login, shows its challenge, and ends it when its login exited or its time
     * ran out; answers whether it still needs watching.
     */
    public function watch(SignInAttempt $attempt): bool
    {
        if (! $attempt->isLive()) {
            return false;
        }

        $protocol = $this->drivers->signInProtocolOf($attempt->driver, $attempt->method);

        if (! $protocol instanceof ContainerSignIn) {
            return false;
        }

        if ($attempt->hasExpired(CarbonImmutable::now())) {
            $this->clearUp($attempt);
            $attempt->end(SignInStatus::Expired, 'The sign-in took too long.');

            return false;
        }

        if ($attempt->container_id === null) {
            $attempt->runIn($this->startLogin($attempt, $protocol));

            return true;
        }

        $output = $this->docker->outputOf($attempt->container_id);
        $challenge = $protocol->challengeFrom($output);

        if ($attempt->status === SignInStatus::Starting && $challenge !== null) {
            $attempt->showChallenge($challenge->address, $challenge->code);
        }

        $exitCode = $this->docker->exitCodeOf($attempt->container_id);

        if ($exitCode === null) {
            return true;
        }

        $this->finish($attempt, $exitCode === 0, $output);

        return false;
    }

    private function startLogin(SignInAttempt $attempt, ContainerSignIn $protocol): string
    {
        $driver = $this->drivers->containerDriver($attempt->driver);
        $config = $this->configFolder($attempt);
        $replies = $this->replyFolder($attempt);
        // Made exactly so even when an earlier version left it private, as the daemon passes through it to mount.
        $this->files->makeFolder(FilePath::in(Place::Accounts, self::SIGN_INS), Permissions::PassThrough);
        $this->files->makeFolder($config, Permissions::OwnerOnly);
        $this->files->changeOwner($config, $this->agentUser->onVolume());
        $this->files->makeFolder($replies, Permissions::Shared);

        $image = $this->images->prepare($driver);
        $this->docker->buildImage($image);

        $containerName = 'journal-sign-in-'.Str::lower($attempt->id);

        return $this->docker->startContainer(new ContainerStart(
            $image->name(),
            $containerName,
            $protocol->command(),
            [],
            [],
            [
                new Mount($this->hostPathOf($config), $protocol->configFolder(), false),
                new Mount($this->hostPathOf($replies), dirname(ContainerSignIn::REPLY_FILE), true),
            ],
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
            $this->clearUp($attempt);
            $attempt->end(SignInStatus::Failed, $this->lastLineOf($output));

            return;
        }

        $account = $this->accountFor($attempt);
        $folder = FilePath::in(Place::Accounts, $account->id);
        $this->files->makeFolder($folder, Permissions::OwnerOnly);
        $this->files->changeOwner($folder, $this->agentUser->onVolume());
        $this->files->move($login, $folder->child($login->name()));
        $this->clearUp($attempt);
        $attempt->complete($account->id);
    }

    /**
     * The saved account a sign-in again is for, signed in by its method now; or a new account named after the method.
     */
    private function accountFor(SignInAttempt $attempt): Account
    {
        if ($attempt->account_id !== null) {
            $account = Account::query()->findOrFail($attempt->account_id);
            $account->signInAgain($attempt->method);

            return $account;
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
        }

        $folder = FilePath::in(Place::Accounts, self::SIGN_INS."/{$attempt->id}");
        $this->files->deleteFolder($folder, Depth::levels(8));
    }

    private function configFolder(SignInAttempt $attempt): FilePath
    {
        return FilePath::in(Place::Accounts, self::SIGN_INS."/{$attempt->id}/config");
    }

    private function replyFolder(SignInAttempt $attempt): FilePath
    {
        return FilePath::in(Place::Accounts, self::SIGN_INS."/{$attempt->id}/answer");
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
}
