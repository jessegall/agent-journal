<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Files\Enums;

use App\Deprecated\Support\Files\Enums\Permission;
/**
 * A named root folder the file funnel may touch; a private root folder holds secrets and is named only by its owner.
 *
 * @deprecated
 */
enum RootFolder: string
{
    case Project = 'project';
    case Accounts = 'accounts';
    case SessionSkills = 'session-skills';
    case DriverStdio = 'driver-stdio';
    case SharingSecrets = 'sharing-secrets';
    case IntegrationCredentials = 'integration-credentials';
    case SharingTunnels = 'sharing-tunnels';
    case Temporary = 'temporary';
    case ProcessOutput = 'process-output';
    case Uploads = 'uploads';

    /**
     * The root folders a path given from outside, such as a command's --file, may lie in.
     *
     * @return list<self>
     */
    public static function notPrivate(): array
    {
        $open = collect(self::cases())->reject(fn (self $rootFolder) => $rootFolder->isPrivate())->all();

        return array_values($open);
    }

    public function isPrivate(): bool
    {
        return match ($this) {
            self::Accounts, self::SharingSecrets, self::SharingTunnels, self::IntegrationCredentials => true,
            self::Project, self::Temporary, self::ProcessOutput, self::SessionSkills, self::DriverStdio, self::Uploads => false,
        };
    }

    public function folderMode(): int
    {
        return Permission::of($this)->folderMode();
    }

    /**
     * The folders inside this root folder the funnel never enters, relative to its root: the project's repository,
     * dependencies, agent worktrees and the folder the accounts live in.
     *
     * @return list<string>
     */
    public function closedFolders(): array
    {
        return match ($this) {
            self::Project => [
                '.journal/worktrees',
                '.git',
                'vendor',
                'node_modules',
                'storage/app/private',
            ],
            self::Accounts, self::SharingSecrets, self::SharingTunnels, self::IntegrationCredentials, self::Temporary,
            self::ProcessOutput, self::SessionSkills, self::DriverStdio, self::Uploads => [],
        };
    }

    /**
     * The configuration key that names this root folder's root folder.
     */
    public function rootSetting(): string
    {
        return match ($this) {
            self::Accounts => 'journal.accounts.root',
            self::SessionSkills => 'journal.accounts.session_skills_root',
            self::DriverStdio => 'journal.accounts.driver_stdio_root',
            self::SharingSecrets => 'journal.sharing.secrets_dir',
            self::IntegrationCredentials => 'journal.integrations.credentials_dir',
            self::SharingTunnels => 'journal.sharing.tunnels_dir',
            self::ProcessOutput => 'filesystems.disks.process-output.root',
            self::Project, self::Temporary, self::Uploads => "journal.files.root_folders.{$this->value}",
        };
    }
}
