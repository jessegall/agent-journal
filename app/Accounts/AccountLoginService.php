<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Drivers\Contracts\PastedSignIn;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Dtos\Depth;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Permissions;
use App\Support\Files\Enums\Place;
use SensitiveParameter;

/**
 * An account's login on the accounts volume: one folder per account, holding the file its driver reads,
 * owned by the user agents run as and readable by it alone.
 */
final readonly class AccountLoginService
{
    /**
     * The user agents' drivers run as in their containers.
     */
    private const int AGENT_USER = 10001;

    public function __construct(private Files $files) {}

    /**
     * Writes the files the pasted secret signs the account in with into its folder, owned by the agents' user and
     * readable by it alone.
     */
    public function write(string $accountId, PastedSignIn $signIn, #[SensitiveParameter] string $secret): void
    {
        $folder = FilePath::in(Place::Accounts, $accountId);
        $this->files->makeFolder($folder, Permissions::OwnerOnly);
        $this->files->changeOwner($folder, self::AGENT_USER);

        foreach ($signIn->loginFilesOf($secret) as $name => $bytes) {
            $file = $folder->child($name);
            $this->files->write($file, $bytes, Permissions::OwnerOnly);
            $this->files->changeOwner($file, self::AGENT_USER);
        }
    }

    /**
     * Removes the account's folder and the login in it, with the driver's own folders a sign-in leaves inside it.
     */
    public function remove(string $accountId): void
    {
        $this->files->deleteFolder(FilePath::in(Place::Accounts, $accountId), Depth::levels(Depth::LEVEL_LIMIT));
    }
}
