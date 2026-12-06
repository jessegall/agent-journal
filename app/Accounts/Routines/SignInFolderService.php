<?php

declare(strict_types=1);

namespace App\Accounts\Routines;

use App\Accounts\Models\SignInAttempt;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\Depth;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Permission;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Container\Attributes\Config;

final readonly class SignInFolderService
{
    private const string ROOT = 'sign-ins';

    public function __construct(
        private FileService $files,
        #[Config('journal.accounts.root')]
        private string $accounts,
    ) {}

    public function prepare(SignInAttempt $attempt, int $ownerId): void
    {
        $root = FilePath::in(RootFolder::Accounts, self::ROOT);
        $config = $this->configuration($attempt);
        $this->files->makeFolder($root, Permission::PassThrough);
        $this->files->makeFolder($config, Permission::OwnerOnly);
        $this->files->changeOwner($config, $ownerId);
        $this->files->makeFolder($this->replies($attempt), Permission::Shared);
    }

    public function configuration(SignInAttempt $attempt): FilePath
    {
        return $this->of($attempt)->child('config');
    }

    public function replies(SignInAttempt $attempt): FilePath
    {
        return $this->of($attempt)->child('answer');
    }

    public function remove(SignInAttempt $attempt): void
    {
        $this->files->deleteFolder($this->of($attempt), Depth::levels(8));
    }

    public function hostPath(FilePath $folder): string
    {
        return "{$this->accounts}/{$folder->relative}";
    }

    private function of(SignInAttempt $attempt): FilePath
    {
        return FilePath::in(RootFolder::Accounts, self::ROOT."/{$attempt->id}");
    }
}
