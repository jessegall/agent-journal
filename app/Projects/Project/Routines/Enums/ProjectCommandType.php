<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Enums;

use App\Projects\Data\GitObservationReceiptData;
use App\Projects\Data\ProjectCloneReceiptData;
use App\Projects\Data\ProjectFolderReceiptData;
use App\Projects\Data\WorktreeReceiptData;

/**
 * What the project manager runs in its temporary container, and the receipt it prints when done.
 */
enum ProjectCommandType: string
{
    case Clone = 'clone';
    case ObserveGit = 'observe';
    case PrepareFolder = 'prepare';
    case Worktree = 'worktree';

    /**
     * The manager's script for the command, in its image's script folder.
     */
    public function script(): string
    {
        return "{$this->value}.php";
    }

    /**
     * @return class-string<ProjectCloneReceiptData|GitObservationReceiptData|ProjectFolderReceiptData|WorktreeReceiptData>
     */
    public function receipt(): string
    {
        return match ($this) {
            self::Clone => ProjectCloneReceiptData::class,
            self::ObserveGit => GitObservationReceiptData::class,
            self::PrepareFolder => ProjectFolderReceiptData::class,
            self::Worktree => WorktreeReceiptData::class,
        };
    }

    /**
     * Whether the export is mounted at the manager's own export folder rather than where the host holds it.
     */
    public function mountsAtExportFolder(): bool
    {
        return $this === self::Clone || $this === self::PrepareFolder;
    }
}
