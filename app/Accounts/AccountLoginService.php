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
    private const string GENERATIONS = 'credential-generations';

    public function __construct(private Files $files, private AgentUserService $agentUser) {}

    public static function generationFolder(string $attemptId): string
    {
        return self::GENERATIONS.'/'.$attemptId;
    }

    /**
     * Writes the files the pasted secret signs the account in with into its folder, owned by the agents' user and
     * readable by it alone.
     */
    public function write(string $accountId, PastedSignIn $signIn, #[SensitiveParameter] string $secret): void
    {
        $folder = FilePath::in(Place::Accounts, $accountId);
        $this->writeFiles($folder, $signIn->loginFilesOf($secret));
    }

    /** @param array<string, string> $loginFiles */
    private function writeFiles(FilePath $folder, #[SensitiveParameter] array $loginFiles): void
    {
        $owner = $this->agentUser->onVolume();
        $this->files->makeFolder($folder, Permissions::OwnerOnly);
        $this->files->changeOwner($folder, $owner);

        foreach ($loginFiles as $name => $bytes) {
            $file = $folder->child($name);
            $this->files->write($file, $bytes, Permissions::OwnerOnly);
            $this->files->changeOwner($file, $owner);
        }
    }

    /** @param array<string, string> $loginFiles */
    public function stage(string $attemptId, #[SensitiveParameter] array $loginFiles): void
    {
        $root = FilePath::in(Place::Accounts, self::GENERATIONS);
        $this->files->makeFolder($root, Permissions::PassThrough);

        $this->files->locked(
            $root->child($attemptId.'.lock'),
            fn () => $this->writeGeneration($root, $attemptId, $loginFiles),
        );
    }

    public function discardGeneration(string $attemptId): void
    {
        $root = FilePath::in(Place::Accounts, self::GENERATIONS);
        $this->files->makeFolder($root, Permissions::PassThrough);
        $this->files->locked($root->child($attemptId.'.lock'), function () use ($root, $attemptId): void {
            $this->files->deleteFolder($root->child($attemptId), Depth::levels(Depth::LEVEL_LIMIT));
            $this->files->deleteFolder($root->child($attemptId.'.writing'), Depth::levels(Depth::LEVEL_LIMIT));
        });
    }

    private function writeGeneration(
        FilePath $root,
        string $attemptId,
        #[SensitiveParameter] array $loginFiles,
    ): void {
        $ready = $root->child($attemptId);

        if ($this->files->isFolder($ready)) {
            return;
        }

        $draft = $root->child($attemptId.'.writing');
        $this->files->deleteFolder($draft, Depth::levels(Depth::LEVEL_LIMIT));
        $this->writeFiles($draft, $loginFiles);
        $this->files->move($draft, $ready);
    }

    /**
     * Removes the account's folder and the login in it, with the driver's own folders a sign-in leaves inside it.
     */
    public function remove(string $accountId): void
    {
        $this->files->deleteFolder(FilePath::in(Place::Accounts, $accountId), Depth::levels(Depth::LEVEL_LIMIT));
    }
}
