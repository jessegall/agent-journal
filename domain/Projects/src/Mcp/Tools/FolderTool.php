<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Mcp\JournalTool;
use Domain\Projects\Data\FolderWorkData;
use Domain\Projects\Mcp\Tools\Concerns\RegistersForFolderAgents;
use Domain\Projects\Support\MachineFolder;
use Laravel\Mcp\Response;

/**
 * A tool for the folder on the user's machine, which only an agent that works in one has.
 */
abstract class FolderTool extends JournalTool
{
    use RegistersForFolderAgents;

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
}
