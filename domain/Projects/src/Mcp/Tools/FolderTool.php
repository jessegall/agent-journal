<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\CurrentActor;
use App\Mcp\JournalTool;
use Domain\Projects\Data\FolderWorkData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectFolderAgent;
use Domain\Projects\Support\MachineFolder;
use Laravel\Mcp\Response;

/**
 * A tool for the folder on the user's machine, which only an agent that works in one has.
 */
abstract class FolderTool extends JournalTool
{
    /**
     * Whether the current agent works in a folder on a machine.
     */
    public function shouldRegister(CurrentActor $current): bool
    {
        return $current->acting()->filter(self::isFolderAgent(...))->isDefined();
    }

    /**
     * What became of the command, with what it printed.
     */
    protected static function responseOf(FolderWorkData $work, MachineFolder $folder): Response
    {
        $exitCode = $work->exitCode->map(static fn (int $code): array => ['exit_code' => $code]);
        $output = $folder->outputOf($work)->map(static fn (string $text): array => ['output' => $text]);

        return Response::json([
            'id' => $work->id,
            'status' => $work->status->value,
            ...$exitCode->getOrElse([]),
            ...$output->getOrElse([]),
        ]);
    }

    /**
     * Whether the actor is an agent in a folder on a machine.
     */
    private static function isFolderAgent(Actor $actor): bool
    {
        return ProjectFolderAgent::queryUnder(Project::query())->forActor($actor)->exists();
    }
}
