<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts;

use App\Engine\Drivers\Accounts\Enums\AccountProvider;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;

/**
 * The provider logins in the journal's accounts folder: one folder per account, holding the provider's login file.
 */
final readonly class AccountLogins
{
    public function __construct(
        private Filesystem $files,
        #[Config('journal.accounts.root')]
        private string $root,
    ) {}

    public function holds(string $accountId, AccountProvider $provider): bool
    {
        return $this->files->exists($this->loginPathOf($accountId, $provider));
    }

    public function loginPathOf(string $accountId, AccountProvider $provider): string
    {
        return "{$this->root}/{$accountId}/{$provider->loginFile()}";
    }
}
