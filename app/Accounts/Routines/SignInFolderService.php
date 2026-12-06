<?php

declare(strict_types=1);

namespace App\Accounts\Routines;

use App\Accounts\Models\SignInAttempt;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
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

    public function prepare(SignInAttempt $attempt): void
    {
        $root = FilePath::in(RootFolder::Accounts, self::ROOT);
        $this->files->makeFolder($root, Permission::PassThrough);
        $this->prepareConfiguration($attempt);
        $this->files->makeFolder($this->replies($attempt), Permission::Shared);
    }

    private function prepareConfiguration(SignInAttempt $attempt): void
    {
        $ownerId = $attempt->volume_uid;

        if ($ownerId === null) {
            throw RoutineActionFailed::withCode('sign_in_uid_unavailable');
        }

        $config = $this->configuration($attempt);
        $this->files->makeFolder($config, Permission::OwnerOnly);
        $this->files->changeOwner($config, $ownerId);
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
