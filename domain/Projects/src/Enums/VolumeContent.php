<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What a volume of an earlier install holds, by what its label says it was made for.
 */
enum VolumeContent: string
{
    use ComparesSelf;
    case ProjectFolder = 'project-folder';
    case ProjectCopy = 'project-copy';
    case ProjectDocker = 'project-docker';
    case AgentFiles = 'agent-files';
    case TemporaryFiles = 'temporary-files';
    case BackupTest = 'backup-test';

    /**
     * What a volume made for the purpose holds. Only the Docker of a project folder carries no label.
     *
     * @param  Option<string>  $purpose
     * @return self
     */
    public static function ofPurpose(Option $purpose = new None()): self
    {
        return $purpose->map(self::ofLabel(...))->getOrElse(self::ProjectDocker);
    }

    /**
     * The words the list says it with.
     */
    public function label(): string
    {
        return match ($this) {
            self::ProjectFolder => __('projects.volume_content.label.project_folder'),
            self::ProjectCopy => __('projects.volume_content.label.project_copy'),
            self::ProjectDocker => __('projects.volume_content.label.project_docker'),
            self::AgentFiles => __('projects.volume_content.label.agent_files'),
            self::TemporaryFiles => __('projects.volume_content.label.temporary_files'),
            self::BackupTest => __('projects.volume_content.label.backup_test'),
        };
    }

    /**
     * What a volume with this purpose on its label holds.
     */
    private static function ofLabel(string $purpose): self
    {
        return match ($purpose) {
            VolumePurpose::Scratch->value => self::AgentFiles,
            VolumePurpose::Temporary->value, VolumePurpose::DiskProbe->value => self::TemporaryFiles,
            StoragePurpose::SeparateCopy->value,
            StoragePurpose::Worktree->value,
            StoragePurpose::CleanCopies->value => self::ProjectCopy,
            StoragePurpose::RestoreTest->value => self::BackupTest,
            default => self::ProjectFolder,
        };
    }
}
