<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Drivers\Contracts\AgentDriver;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use SensitiveParameter;

/**
 * An account's login on the accounts volume: one folder per account, holding the file its driver's program reads,
 * owned by the user agents run as and readable by it alone.
 */
final readonly class AccountLoginService
{
    /**
     * The user agents' programs run as in their containers.
     */
    private const int AGENT_USER = 10001;

    public function __construct(
        private Filesystem $files,
        #[Config('journal.docker.accounts_root')]
        private string $accounts,
    ) {}

    /**
     * Writes the pasted login into the account's folder as the file the driver's program reads.
     */
    public function write(string $accountId, AgentDriver $driver, #[SensitiveParameter] string $login): void
    {
        $folder = $this->folderOf($accountId);
        $file = $folder.'/'.basename($driver->credentialsFile());

        $this->files->ensureDirectoryExists($folder, 0700);
        $this->files->put($file, $driver->loginFileOf($login));
        chmod($file, 0600);
        chown($folder, self::AGENT_USER);
        chown($file, self::AGENT_USER);
    }

    /**
     * Removes the account's folder and the login in it.
     */
    public function remove(string $accountId): void
    {
        $this->files->deleteDirectory($this->folderOf($accountId));
    }

    private function folderOf(string $accountId): string
    {
        return "{$this->accounts}/{$accountId}";
    }
}
