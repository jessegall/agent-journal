<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\AddPhaseTasks;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Plans\PlanCommand;
use Domain\Plans\Policies\PlanPolicy;

/**
 * Puts tasks, named by id, at the end of a phase in the order given.
 *
 * @extends PlanCommand<null>
 */
#[Authorize(PlanPolicy::class, AccessType::Create)]
final readonly class AddPhaseTasksCommand extends PlanCommand
{
    public const int MAX_TASKS = 100;

    /**
     * @param  list<string>  $taskIds
     */
    public function __construct(
        public string $phaseId,
        public array $taskIds,
        public int $expectedRevision,
    ) {}
}
