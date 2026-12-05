<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Tasks\Contracts\TaskActivityRepository;
use Domain\Tasks\Data\TaskProofsData;
use Domain\Tasks\Http\Requests\TaskRequest;

/**
 * A page of the proofs on a task's Proofs tab.
 *
 * @extends Resolver<TaskProofsData>
 */
final class TaskProofsResolver extends Resolver
{
    private const int PROOFS_PER_PAGE = 30;

    public function __construct(
        private readonly TaskRequest $request,
        private readonly TaskActivityRepository $proofs,
    ) {}

    public function resolve(): TaskProofsData
    {
        return $this->proofsOf($this->request, $this->request->targetId());
    }

    private function proofsOf(TaskRequest $input, string $taskId): TaskProofsData
    {
        $after = $input->proofsAfter();
        $page = $this->proofs->proofsOf($taskId, $after, self::PROOFS_PER_PAGE);

        $fields = [
            'after' => $after,
            'proofs' => $page->proofs,
        ];

        if ($page->nextAfter !== null) {
            $fields['nextAfter'] = $page->nextAfter;
        }

        return TaskProofsData::from($fields);
    }
}
