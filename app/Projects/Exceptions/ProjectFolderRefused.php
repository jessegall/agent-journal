<?php

declare(strict_types=1);

namespace App\Projects\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Concerns\RendersRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A folder that cannot be connected or granted: the installation does not export it, another project holds it, it is
 * not verified and ready yet, or the access asked for is not offered yet.
 */
final class ProjectFolderRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    private function __construct(string $message, private readonly RefusalCode $codeForRefusal)
    {
        parent::__construct($message);
    }

    public static function unknownExport(string $export): self
    {
        return new self("The installation exports no folder {$export}: add it to the export list first.", RefusalCode::RecordUnavailable);
    }

    public static function gitUnreadable(string $diagnostic): self
    {
        return new self("The project's Git repository cannot be read ({$diagnostic}): repair it, then start again.", RefusalCode::Conflict);
    }

    public static function noStartCommit(string $projectId): self
    {
        $message = "Project {$projectId} has no commit to start a checkout from: commit once in its folder, then start again.";

        return new self($message, RefusalCode::Conflict);
    }

    public static function repositoriesUnavailable(): self
    {
        return new self('Repositories are not available: switch Integrations on to clone one.', RefusalCode::Unavailable);
    }

    public static function attemptEnded(): self
    {
        return new self('This request to add a folder has ended: copy a new link command from the Projects page and run it in the folder.', RefusalCode::Conflict);
    }

    public static function codeUnknown(): self
    {
        return new self('This link command no longer works: copy a new one from the Projects page.', RefusalCode::RecordUnavailable);
    }

    public static function exportRequested(string $export): self
    {
        return new self("A folder named {$export} is asked for already: choose another name.", RefusalCode::Conflict);
    }

    public static function folderLinked(string $export): self
    {
        return new self("This folder is linked already, as {$export}.", RefusalCode::Conflict);
    }

    public static function exportTaken(string $export): self
    {
        return new self("The exported folder {$export} already belongs to another project.", RefusalCode::Conflict);
    }

    public static function keyBelongsToAnotherFolder(): self
    {
        return new self('This key belongs to a different linked folder.', RefusalCode::Conflict);
    }

    public static function folderUnlinked(): self
    {
        return new self('This folder is no longer linked to the journal: paste its line from the Projects page again.', RefusalCode::RecordUnavailable);
    }

    public static function removed(string $export): self
    {
        return new self("The exported folder {$export} belongs to a removed project: reattach that project instead.", RefusalCode::Conflict);
    }

    public static function worktreeInUse(string $treeId): self
    {
        return new self("The worktree {$treeId} is in use by its agent's running session: end that session first.", RefusalCode::Conflict);
    }

    public static function worktreeRemovalPending(string $treeId): self
    {
        $message = "Worktree {$treeId} is being removed. Wait for removal before starting the agent.";

        return new self($message, RefusalCode::Conflict);
    }

    public static function worktreesRetained(string $projectId): self
    {
        return new self("Project {$projectId} still keeps agents' worktrees: remove each clean one first, or keep the project.", RefusalCode::Conflict);
    }

    public static function nothingToRemove(string $projectId): self
    {
        return new self("Project {$projectId} has no folder to disconnect.", RefusalCode::RecordUnavailable);
    }

    public static function worktreesNotOffered(string $diagnostic): self
    {
        return new self("The folder offers no Git worktrees ({$diagnostic}): it needs a plain Git checkout with a commit.", RefusalCode::Unavailable);
    }

    public static function worktreeNotMade(string $diagnostic): self
    {
        return new self("The agent's worktree of the project could not be made ({$diagnostic}): the project needs a plain Git checkout with a commit.", RefusalCode::Unavailable);
    }

    public static function notReady(string $projectId): self
    {
        return new self("The folder of project {$projectId} is not verified and ready, so no agent may be granted it yet.", RefusalCode::Unavailable);
    }

    public static function writesNotOffered(string $diagnostic): self
    {
        return new self("The folder did not pass the write check ({$diagnostic}), so it is offered read only: give the agents' user write access and connect it again.", RefusalCode::Unavailable);
    }

    public function refusalCode(): RefusalCode
    {
        return $this->codeForRefusal;
    }

    protected function status(): int
    {
        if ($this->codeForRefusal === RefusalCode::Conflict) {
            return 409;
        }

        return 422;
    }
}
