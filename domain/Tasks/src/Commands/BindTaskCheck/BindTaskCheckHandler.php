<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\BindTaskCheck;

use App\Bus\Contracts\ResultReceiptGate;
use App\Processes\Dtos\PublishedResult;
use App\Processes\Enums\ResultOutcome;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(Task::class, [
    new PredicateScope('acrossProjects'),
    new PredicateScope('checkedByReceipt', new Bind('receiptId')),
])]

final readonly class BindTaskCheckHandler extends TaskCommandHandler
{
    /**
     * @param  TaskResolver<Option<Task>>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private ResultReceiptGate $receipts,

    ) {}

    public function handle(BindTaskCheckCommand $command): void
    {
        $receipt = $this->receipts->find($command->receiptId);
        $available = $receipt->filter(self::isAvailable(...));

        if ($available->isEmpty()) {
            return;
        }

        $result = $available->get();

        $task = $this->task->resolve();
        $found = $task->flatMap(static fn (Task $task) => $task->checkOfProcessRun($result->runId));

        if ($found->isEmpty()) {
            return;
        }

        $check = $found->get();

        $check->bind($result);
    }

    private static function isAvailable(PublishedResult $result): bool
    {
        return $result->outcome !== ResultOutcome::Unavailable;
    }
}
