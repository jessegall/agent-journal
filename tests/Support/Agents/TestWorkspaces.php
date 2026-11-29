<?php

declare(strict_types=1);

namespace Tests\Support\Agents;

use App\Agents\Values\SessionWorkspace;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Values\ProjectWorkspace;

/**
 * The workspaces a test's containers are compiled for: an agent of the installation's own environment working in the
 * source directly or in its own worktree.
 */
final class TestWorkspaces
{
    public const string ENVIRONMENT = '01JENVIRONMENT0000000000001';

    public const string AGENT = '01JAGENT00000000000000000001';

    public static function direct(bool $isWritable = true): SessionWorkspace
    {
        return new SessionWorkspace(WorkspaceMode::Direct, self::ENVIRONMENT, self::AGENT, $isWritable);
    }

    /**
     * A linked folder worked directly, which keeps the journal's own .journal folder.
     */
    public static function linkedFolder(bool $isWritable = true): SessionWorkspace
    {
        return new SessionWorkspace(
            WorkspaceMode::Direct,
            self::ENVIRONMENT,
            self::AGENT,
            $isWritable,
            ProjectSourceType::Binding,
        );
    }

    public static function worktree(bool $isWritable = true): SessionWorkspace
    {
        return new SessionWorkspace(WorkspaceMode::Worktree, self::ENVIRONMENT, self::AGENT, $isWritable);
    }

    /**
     * The installation's own environment, worked directly.
     */
    public static function installation(): ProjectWorkspace
    {
        return new ProjectWorkspace(
            '01JPROJECT000000000000000001',
            self::ENVIRONMENT,
            ProjectSourceType::Installation,
            self::ENVIRONMENT,
            WorkspaceMode::Direct,
        );
    }
}
