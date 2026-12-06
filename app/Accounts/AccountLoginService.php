<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Accounts\Exceptions\SignInRefused;
use App\Drivers\Contracts\PastedSignIn;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\Depth;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Permission;
use App\Support\Files\Enums\RootFolder;
use SensitiveParameter;

/**
 * An account's login on the accounts volume: one folder per account, holding the file its driver reads,
 * owned by the user agents run as and readable by it alone.
 */
final readonly class AccountLoginService
{
    private const string GENERATIONS = 'credential-generations';

    public function __construct(private FileService $files, private AgentUserService $agentUser) {}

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
        $folder = FilePath::in(RootFolder::Accounts, $accountId);
        $this->writeFiles($folder, $signIn->loginFilesOf($secret), $this->agentUser->onVolume());
    }

    /**
     * @param  array<string, string>  $files
     */
    private function writeFiles(FilePath $folder, #[SensitiveParameter] array $files, int $owner): void
    {
        $this->files->makeFolder($folder, Permission::OwnerOnly);
        $this->files->changeOwner($folder, $owner);

        foreach ($files as $name => $bytes) {
            $file = $folder->child($name);
            $this->files->write($file, $bytes, Permission::OwnerOnly);
            $this->files->changeOwner($file, $owner);
        }
    }

    /**
     * @param  array<string, string>  $files
     */
    public function stage(string $attemptId, #[SensitiveParameter] array $files): void
    {
        $this->stageForOwner($attemptId, $files, $this->agentUser->onVolume());
    }

    /**
     * @param  array<string, string>  $files
     */
    public function stageForOwner(string $attemptId, #[SensitiveParameter] array $files, int $owner): void
    {
        $root = FilePath::in(RootFolder::Accounts, self::GENERATIONS);
        $this->files->makeFolder($root, Permission::PassThrough);

        $lock = $root->child($attemptId.'.lock');

        $this->files->locked(
            $lock,
            fn () => $this->writeGeneration($root, $attemptId, $files, $owner),
        );
    }

    public function discardGeneration(string $attemptId): void
    {
        $root = FilePath::in(RootFolder::Accounts, self::GENERATIONS);
        $this->files->makeFolder($root, Permission::PassThrough);
        $lock = $root->child($attemptId.'.lock');
        $this->files->locked($lock, fn () => $this->deleteGeneration($root, $attemptId));
    }

    private function deleteGeneration(FilePath $root, string $attemptId): void
    {
        $depth = Depth::levels(Depth::LEVEL_LIMIT);
        $ready = $root->child($attemptId);
        $draft = $root->child($attemptId.'.writing');
        $this->files->deleteFolder($ready, $depth);
        $this->files->deleteFolder($draft, $depth);
    }

    /**
     * @param  array<string, string>  $files
     */
    private function writeGeneration(
        FilePath $root,
        string $attemptId,
        #[SensitiveParameter]
        array $files,
        int $owner,
    ): void {
        $ready = $root->child($attemptId);

        if ($this->files->isFolder($ready)) {
            $this->assertSameCredential($ready, $attemptId, $files);

            return;
        }

        $draft = $root->child($attemptId.'.writing');
        $this->files->deleteFolder($draft, Depth::levels(Depth::LEVEL_LIMIT));
        $this->writeFiles($draft, $files, $owner);
        $this->files->move($draft, $ready);
    }

    /**
     * @param  array<string, string>  $files
     */
    private function assertSameCredential(
        FilePath $folder,
        string $attemptId,
        #[SensitiveParameter]
        array $files,
    ): void {
        foreach ($files as $name => $bytes) {
            $path = $folder->child($name);
            $staged = $this->files->readWhenPresent($path);

            if ($staged->isEmpty() || ! hash_equals($staged->get(), $bytes)) {
                throw SignInRefused::changedReply($attemptId);
            }
        }
    }

    /**
     * Removes the account's folder and the login in it, with the driver's own folders a sign-in leaves inside it.
     */
    public function remove(string $accountId): void
    {
        $this->files->deleteFolder(FilePath::in(RootFolder::Accounts, $accountId), Depth::levels(Depth::LEVEL_LIMIT));
    }
}
