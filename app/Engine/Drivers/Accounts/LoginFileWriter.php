<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Override;
use SensitiveParameter;
use Illuminate\Container\Attributes\Scoped;

/**
 * The provider logins in the journal's accounts folder: one folder per account, holding the provider's login file.
 */
#[Scoped]
final readonly class LoginFileWriter implements Contracts\LoginFileWriter
{
    private const string SESSIONS_FOLDER = 'sessions';

    /**
     * The file that names the sign-in an account's login was last renewed by.
     */
    private const string RENEWAL_FILE = 'renewed_by';

    private const int SHARED_FOLDER_MODE = 0777;

    private const int LOGIN_FILE_MODE = 0644;

    /**
     * The image of the container that copies sessions.
     */
    private const string COPY_IMAGE = 'journal-session-copy';

    /**
     * The dockerfile of that image.
     */
    private const string COPY_DOCKERFILE = 'app/Drivers/resources/session-copy/Dockerfile';

    /**
     * The image of the container that copies one session.
     */
    private const string FETCH_IMAGE = 'journal-session-fetch';

    /**
     * The dockerfile of that image.
     */
    private const string FETCH_DOCKERFILE = 'app/Drivers/resources/session-fetch/Dockerfile';

    /**
     * How that container ends when no account has the session.
     */
    private const int NOWHERE = 3;

    /**
     * How long a folder stays after it was last changed, in seconds: that of a sign-in is not of an account yet.
     */
    private const int KEPT_SECONDS_LIMIT = 86_400;

    /**
     * The image of the container that removes a session.
     */
    private const string REMOVAL_IMAGE = 'journal-session-removal';

    /**
     * The dockerfile of that image.
     */
    private const string REMOVAL_DOCKERFILE = 'app/Drivers/resources/session-removal/Dockerfile';

    /**
     * What the id of a session looks like. Nothing else is looked for, as every file whose name holds it goes.
     */
    private const string SESSION_ID = '/^[0-9A-Za-z-]{20,64}$/D';

    /**
     * The seconds a copy or the removal of sessions may take.
     */
    private const int SESSION_SECONDS_LIMIT = 600;

    public function __construct(
        private Filesystem $files,
        private ShortLivedContainerRunner $containers,
        #[Config('journal.accounts.root')]
        private string $root,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasLogin(string $accountId, AccountProvider $provider): bool
    {
        return $this->files->exists($this->loginPathOf($accountId, $provider));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function setupTokenOf(string $accountId, AccountProvider $provider): Option
    {
        if (! $this->hasLogin($accountId, $provider)) {
            return None::create();
        }

        $path = $this->loginPathOf($accountId, $provider);

        return $provider->signIn()->setupTokenIn($this->files->get($path));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sessionsPathOf(string $accountId): string
    {
        $path = $this->sessionsFolderOf($accountId);

        $this->files->ensureDirectoryExists($path);

        $this->files->chmod($path, self::SHARED_FOLDER_MODE);

        return $path;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function write(string $accountId, AccountProvider $provider, #[SensitiveParameter] string $login): void
    {
        $path = $this->loginPathOf($accountId, $provider);

        $this->files->ensureDirectoryExists(dirname($path));

        $isWhole = $this->files->put($path, $login) === strlen($login);

        if (! $isWhole || ! $this->files->chmod($path, self::LOGIN_FILE_MODE)) {
            throw AccountRefused::loginNotSaved();
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function renew(string $accountId, string $loginId, AccountProvider $provider): void
    {
        $staged = $this->loginPathOf($loginId, $provider);

        if (! $this->files->exists($staged)) {
            return;
        }

        if ($this->isNewerSignIn($accountId, $loginId)) {
            $this->write($accountId, $provider, $this->files->get($staged));

            $this->files->put("{$this->root}/{$accountId}/".self::RENEWAL_FILE, $loginId);
        }

        if (! $this->files->deleteDirectory("{$this->root}/{$loginId}")) {
            throw AccountRefused::loginNotRemoved();
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function erase(string $accountId, AccountProvider $provider): void
    {
        $path = $this->loginPathOf($accountId, $provider);

        if ($this->files->exists($path) && ! $this->files->delete($path)) {
            throw AccountRefused::loginNotRemoved();
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeFoldersExcept(array $accountIds): void
    {
        if (! $this->files->isDirectory($this->root)) {
            return;
        }

        $oldest = CarbonImmutable::now()->subSeconds(self::KEPT_SECONDS_LIMIT)->getTimestamp();

        foreach ($this->files->directories($this->root) as $folder) {
            $isOfAccount = Str::isUlid(basename($folder)) && ! in_array(basename($folder), $accountIds, true);

            if ($isOfAccount && $this->files->lastModified($folder) < $oldest) {
                $this->files->deleteDirectory($folder);
            }
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function copySessions(string $accountId, string $newAccountId): void
    {
        $sessions = $this->sessionsPathOf($accountId);

        if ($this->files->isEmptyDirectory($sessions)) {
            return;
        }

        $mounts = [
            Mount::readOnly($sessions, '/source'),
            Mount::writable($this->sessionsPathOf($newAccountId), '/target'),
        ];

        // Agents write in both folders, so the copy runs as their user: a link in one leads nowhere they may not go.
        $this->resultOf(self::COPY_IMAGE, self::COPY_DOCKERFILE, new EnvironmentVariableBag(), $mounts);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fetchSession(string $sessionId, array $accountIds, string $newAccountId): bool
    {
        $mounts = [Mount::writable($this->sessionsPathOf($newAccountId), '/target')];

        foreach (array_diff($accountIds, [$newAccountId]) as $accountId) {
            $folder = $this->sessionsFolderOf($accountId);

            if ($this->files->isDirectory($folder)) {
                $mounts[] = Mount::readOnly($folder, "/accounts/{$accountId}");
            }
        }

        if (preg_match(self::SESSION_ID, $sessionId) !== 1) {
            throw AccountRefused::sessionNotCopied();
        }

        // Agents write in every one of these folders, so the copy runs as their user.
        $environment = new EnvironmentVariableBag()->with('SESSION_ID', $sessionId);
        $result = $this->resultOf(self::FETCH_IMAGE, self::FETCH_DOCKERFILE, $environment, $mounts);

        if ($result->hasExitedWith(self::NOWHERE)) {
            return false;
        }

        if (! $result->hasExitedWith(0)) {
            throw AccountRefused::sessionNotCopied();
        }

        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeSession(string $sessionId, array $accountIds): void
    {
        $mounts = [];

        foreach ($accountIds as $accountId) {
            $folder = $this->sessionsFolderOf($accountId);

            if ($this->files->isDirectory($folder)) {
                $mounts[] = Mount::writable($folder, "/accounts/{$accountId}");
            }
        }

        if ($mounts === [] || preg_match(self::SESSION_ID, $sessionId) !== 1) {
            return;
        }

        // Agents wrote the folders in it as their own user, so no other user can remove what they hold.
        $environment = new EnvironmentVariableBag()->with('SESSION_ID', $sessionId);
        $result = $this->resultOf(self::REMOVAL_IMAGE, self::REMOVAL_DOCKERFILE, $environment, $mounts);

        if (! $result->hasExitedWith(0)) {
            throw AccountRefused::sessionNotRemoved();
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function loginPathOf(string $accountId, AccountProvider $provider): string
    {
        return "{$this->root}/{$accountId}/{$provider->signIn()->loginFile()}";
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function lentDigestOf(string $accountId): Option
    {
        foreach (Account::findById($accountId) as $account) {
            $path = $this->loginPathOf($account->id, $account->provider);

            if ($this->isLentFrom($account->provider, $path)) {
                $login = $this->files->get($path);

                return new Some(hash('sha256', $login));
            }
        }

        return None::create();
    }

    /**
     * Whether drivers of the provider are lent a copy of the login saved at the path.
     */
    private function isLentFrom(AccountProvider $provider, string $path): bool
    {
        return $provider->signIn()->lendsCopy() && $this->files->isFile($path);
    }

    /**
     * Whether no sign-in started after this one has renewed the account's login.
     */
    private function isNewerSignIn(string $accountId, string $loginId): bool
    {
        $marker = "{$this->root}/{$accountId}/".self::RENEWAL_FILE;

        return ! $this->files->exists($marker) || strcmp($loginId, $this->files->get($marker)) > 0;
    }

    /**
     * The path of the account's folder of session transcripts, whether it is there or not.
     */
    private function sessionsFolderOf(string $accountId): string
    {
        return "{$this->root}/{$accountId}/".self::SESSIONS_FOLDER;
    }

    /**
     * How a container without a network ended that works in the sessions of accounts.
     *
     * @param  string  $image
     * @param  string  $dockerfile
     * @param  EnvironmentVariableBag  $environment
     * @param  list<Mount>  $mounts
     * @return ContainerResult
     */
    private function resultOf(
        string $image,
        string $dockerfile,
        EnvironmentVariableBag $environment,
        array $mounts,
    ): ContainerResult {
        $start = ContainerStart::shortLived($image, $environment, $mounts)->withoutNetwork();

        return $this->containers->run(
            new ShortLivedContainer($start, self::SESSION_SECONDS_LIMIT)->builtFrom($dockerfile),
        );
    }
}
