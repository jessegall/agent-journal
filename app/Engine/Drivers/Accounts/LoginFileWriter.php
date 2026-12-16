<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;

/**
 * The provider logins in the journal's accounts folder: one folder per account, holding the provider's login file.
 */
final readonly class LoginFileWriter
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
     * Whether the account's folder holds a login of the provider.
     */
    public function hasLogin(string $accountId, AccountProvider $provider): bool
    {
        return $this->files->exists($this->loginPathOf($accountId, $provider));
    }

    /**
     * The account's folder of session transcripts, made on first use and open to the agents' user, so a run resumes a
     * session an earlier container of the same account wrote.
     */
    public function sessionsPathOf(string $accountId): string
    {
        $path = "{$this->root}/{$accountId}/".self::SESSIONS_FOLDER;

        $this->files->ensureDirectoryExists($path);

        $this->files->chmod($path, self::SHARED_FOLDER_MODE);

        return $path;
    }

    /**
     * Writes the provider's login into the account's folder, readable by the agents' user, which mounts it read-only.
     */
    public function write(string $accountId, AccountProvider $provider, string $login): void
    {
        $path = $this->loginPathOf($accountId, $provider);

        $this->files->ensureDirectoryExists(dirname($path));
        $this->files->put($path, $login);
        $this->files->chmod($path, self::LOGIN_FILE_MODE);
    }

    /**
     * Gives the account the login of a new sign-in and removes the new sign-in's folder.
     */
    public function renew(string $accountId, string $loginId, AccountProvider $provider): void
    {
        $login = $this->files->get($this->loginPathOf($loginId, $provider));

        $this->write($accountId, $provider, $login);

        $this->files->deleteDirectory("{$this->root}/{$loginId}");
    }

    /**
     * Erases the account's login; its sessions stay, so agents moved to another account can take them along.
     */
    public function erase(string $accountId, AccountProvider $provider): void
    {
        $this->files->delete($this->loginPathOf($accountId, $provider));
    }

    /**
     * Copies the session transcripts of one account to another, so agents moved there resume where they were.
     */
    public function copySessions(string $accountId, string $newAccountId): void
    {
        $this->files->copyDirectory($this->sessionsPathOf($accountId), $this->sessionsPathOf($newAccountId));
    }

    /**
     * The path of the account's login file for the provider.
     */
    public function loginPathOf(string $accountId, AccountProvider $provider): string
    {
        return "{$this->root}/{$accountId}/{$provider->loginFile()}";
    }
}
