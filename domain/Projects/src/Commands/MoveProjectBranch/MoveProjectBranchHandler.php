<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\MoveProjectBranch;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\MoveProjectBranchData;
use Domain\Projects\Jobs\MoveProjectBranch;
use Domain\Projects\Models\Project;
use Generator;
use Illuminate\Support\Str;

/**
 * Queues the move, as Git never runs while a command is handled.
 */
#[Handles(MoveProjectBranchCommand::class)]
final readonly class MoveProjectBranchHandler extends CommandHandler
{
    /**
     * The id of the move, with the work of doing it.
     *
     * @param  Project  $project
     * @param  MoveProjectBranchData  $data
     * @return Generator<int, MoveProjectBranch, mixed, string>
     */
    public function handle(Project $project, MoveProjectBranchData $data): Generator
    {
        $moveId = strtolower((string) Str::ulid());

        yield new MoveProjectBranch($project->id, $moveId, $data);

        return $moveId;
    }
}
