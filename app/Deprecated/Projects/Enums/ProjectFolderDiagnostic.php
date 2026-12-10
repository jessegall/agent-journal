<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Enums;

/**
 * Why a project folder or one of its worktrees cannot be used, as the folder manager reports it, each with the
 * sentence the owner reads on the Projects page.
 *
 * @deprecated
 */
enum ProjectFolderDiagnostic: string
{
    case ExportMissing = 'export_missing';
    case ExportNotAFolder = 'export_not_a_folder';
    case ExportNotWritable = 'export_not_writable';
    case ExcludeNotWritable = 'exclude_not_writable';
    case WriteNotKept = 'write_not_kept';
    case WriteNotOwnedByAgents = 'write_not_owned_by_agents';
    case MarkerFolderNotAFolder = 'marker_folder_not_a_folder';
    case MarkerMissing = 'marker_missing';
    case MarkerOfAnotherFolder = 'marker_of_another_folder';
    case MarkerUnreadable = 'marker_unreadable';
    case SourceIdentityChanged = 'source_identity_changed';
    case NotAPlainGitCheckout = 'not_a_plain_git_checkout';
    case SubmodulesNotSupported = 'submodules_not_supported';
    case MovedWorkingTreeNotSupported = 'moved_working_tree_not_supported';
    case NoFreeBranchName = 'no_free_branch_name';
    case BranchMissing = 'branch_missing';
    case UnknownFolderAtWorktreePath = 'unknown_folder_at_worktree_path';
    case WorktreeBusyOrLocked = 'worktree_busy_or_locked';
    case WorktreeHasLocalFiles = 'worktree_has_local_files';
    case WorktreeNotRegistered = 'worktree_not_registered';
    case WorktreeOnAnotherBranch = 'worktree_on_another_branch';
    case WorktreeStillThere = 'worktree_still_there';

    /**
     * The sentence for a code the manager reported, nothing for no code; a code this list does not know is shown as the
     * manager wrote it.
     */
    public static function sentenceFor(string|null $code = null): string|null
    {
        if ($code === null) {
            return null;
        }

        $diagnostic = self::tryFrom($code);

        if ($diagnostic === null) {
            return "The folder manager reported {$code}.";
        }

        return $diagnostic->sentence();
    }

    public function sentence(): string
    {
        return match ($this) {
            self::ExportMissing => 'The folder is gone from this machine: restore it, then Retry.',
            self::ExportNotAFolder => 'The path is a file, not a folder: name a folder.',
            self::ExportNotWritable,
            self::WriteNotKept,
            self::WriteNotOwnedByAgents => 'Agents run, who cannot write here: chown -R 10001:10001 the folder, then Retry.',
            self::ExcludeNotWritable => "Agents cannot write the folder's .git/info/exclude: give uid 10001 write access to .git, then Retry.",
            self::MarkerFolderNotAFolder => "The folder's .journal is not a folder: remove or rename it, then Retry.",
            self::MarkerMissing,
            self::MarkerUnreadable => "The journal's mark in the folder's .journal is missing or unreadable: Retry to write it again.",
            self::MarkerOfAnotherFolder => 'The folder is marked as another project: remove its .journal folder to connect it here.',
            self::SourceIdentityChanged => 'A different folder now sits at this path: Check again to connect what is there now.',
            self::NotAPlainGitCheckout => 'Agents get their own worktrees only of a plain Git checkout with a first commit.',
            self::SubmodulesNotSupported => 'Agents get no worktrees of a repository with submodules.',
            self::MovedWorkingTreeNotSupported => 'Agents get no worktrees of a repository whose working tree was moved.',
            self::NoFreeBranchName => 'No free branch name was left for a worktree.',
            self::BranchMissing => "The worktree's branch is missing.",
            self::UnknownFolderAtWorktreePath => 'Another folder sits where the worktree goes; it is left untouched.',
            self::WorktreeBusyOrLocked => 'The worktree is busy or locked; try again when it is free.',
            self::WorktreeHasLocalFiles => 'The worktree has files that are not committed; they are kept.',
            self::WorktreeNotRegistered => 'Git does not know this worktree; it is left untouched.',
            self::WorktreeOnAnotherBranch => 'The worktree is on another branch; it is left untouched.',
            self::WorktreeStillThere => 'The worktree is still there.',
        };
    }
}
