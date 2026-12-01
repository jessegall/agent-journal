<?php

declare(strict_types=1);

namespace App\Projects\Enums;

/**
 * Why a start location, or its Git worktree, cannot be chosen now, in the words the starter reads.
 */
enum LocationRefusal: string
{
    case Unavailable = 'unavailable';
    case MachineOffline = 'machine-offline';
    case FolderPending = 'folder-pending';
    case SourceMissing = 'source-missing';
    case ImportsUnavailable = 'imports-unavailable';
    case NotGitFolder = 'not-git-folder';
    case NoCommitYet = 'no-commit-yet';
    case GitUnproved = 'git-unproved';
    case WorktreeUnproved = 'worktree-unproved';
    case TerminalOnly = 'terminal-only';
    case HostOnly = 'host-only';

    public function text(): string
    {
        return match ($this) {
            self::Unavailable => 'This project location is not available.',
            self::MachineOffline => 'Its machine is offline.',
            self::FolderPending => 'Its folder is not set up yet.',
            self::SourceMissing => 'This journal has no workspace set up for its environment.',
            self::ImportsUnavailable => 'This project is still being loaded from Git, or its load failed.',
            self::NotGitFolder => 'Not a Git folder.',
            self::NoCommitYet => 'No commit yet.',
            self::GitUnproved => 'Its machine has not shown a Git folder with a commit yet.',
            self::WorktreeUnproved => 'Its machine has not yet proved it can keep an agent to a worktree of its own.',
            self::TerminalOnly => 'Its machine runs agents only in its own terminal: Docker is off or not checked.',
            self::HostOnly => 'This journal runs its agents on its own host, not in containers.',
        };
    }
}
