<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Override;

/**
 * The provider logins in the journal's accounts folder: one folder per account, holding the provider's login file.
 */
final readonly class LoginFileWriter implements Contracts\LoginFileWriter
{
    /**
     * The sessions folder.
     */
    private const string SESSIONS_FOLDER = 'sessions';

    /**
     * The shared folder mode.
     */
    private const int SHARED_FOLDER_MODE = 0777;

    /**
     * The login file mode.
     */
    private const int LOGIN_FILE_MODE = 0644;

    public function __construct(
        private Filesystem $files,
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
    public function sessionsPathOf(string $accountId): string
    {
        $path = "{$this->root}/{$accountId}/".self::SESSIONS_FOLDER;

        $this->files->ensureDirectoryExists($path);

        $this->files->chmod($path, self::SHARED_FOLDER_MODE);

        return $path;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function write(string $accountId, AccountProvider $provider, string $login): void
    {
        $path = $this->loginPathOf($accountId, $provider);

        $this->files->ensureDirectoryExists(dirname($path));
        $this->files->put($path, $login);
        $this->files->chmod($path, self::LOGIN_FILE_MODE);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function renew(string $accountId, string $loginId, AccountProvider $provider): void
    {
        $login = $this->files->get($this->loginPathOf($loginId, $provider));

        $this->write($accountId, $provider, $login);

        $this->files->deleteDirectory("{$this->root}/{$loginId}");
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function erase(string $accountId, AccountProvider $provider): void
    {
        $this->files->delete($this->loginPathOf($accountId, $provider));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function copySessions(string $accountId, string $newAccountId): void
    {
        $this->files->copyDirectory($this->sessionsPathOf($accountId), $this->sessionsPathOf($newAccountId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function loginPathOf(string $accountId, AccountProvider $provider): string
    {
        return "{$this->root}/{$accountId}/{$provider->loginFile()}";
    }
}
