<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Override;
use SensitiveParameter;

/**
 * The provider logins in the journal's accounts folder: one folder per account, holding the provider's login file.
 */
final readonly class LoginFileWriter implements Contracts\LoginFileWriter
{
    private const string SESSIONS_FOLDER = 'sessions';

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

        return $provider->setupTokenIn($this->files->get($path));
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
        $login = $this->files->get($this->loginPathOf($loginId, $provider));

        $this->write($accountId, $provider, $login);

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
        $this->containers->resultWithoutNetwork(
            self::COPY_IMAGE,
            self::COPY_DOCKERFILE,
            new EnvironmentVariableBag(),
            $mounts,
            self::SESSION_SECONDS_LIMIT,
        );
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
        $result = $this->containers->resultWithoutNetwork(
            self::REMOVAL_IMAGE,
            self::REMOVAL_DOCKERFILE,
            new EnvironmentVariableBag()->with('SESSION_ID', $sessionId),
            $mounts,
            self::SESSION_SECONDS_LIMIT,
        );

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
        return "{$this->root}/{$accountId}/{$provider->loginFile()}";
    }

    /**
     * The path of the account's folder of session transcripts, whether it is there or not.
     */
    private function sessionsFolderOf(string $accountId): string
    {
        return "{$this->root}/{$accountId}/".self::SESSIONS_FOLDER;
    }
}
