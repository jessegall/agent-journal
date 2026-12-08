<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\Contracts\ScrollPageResolver;
use App\Http\Pages\PageDataResolver;
use Domain\Tasks\Contracts\TaskActivityRepository;
use Domain\Tasks\Data\TaskProofsData;
use Domain\Tasks\Http\Requests\TaskRequest;
use Illuminate\Container\Attributes\Scoped;
use Inertia\ScrollMetadata;
use Spatie\LaravelData\Optional;

/**
 * A page of the proofs on a task's Proofs tab, the first with the tab and each older one added below it.
 *
 * @extends PageDataResolver<TaskProofsData>
 *
 * @implements ScrollPageResolver<TaskProofsData>
 */
#[Scoped]
final class TaskProofsDataResolver extends PageDataResolver implements ScrollPageResolver
{
    private const int PROOFS_PER_PAGE = 30;

    public function __construct(
        private readonly TaskRequest $request,
        private readonly TaskActivityRepository $proofs,
    ) {}

    protected function resolveValue(): TaskProofsData
    {
        return $this->proofsOf($this->request, $this->request->targetId());
    }

    public function itemsField(): string
    {
        return 'proofs';
    }

    public function pagesAround(mixed $page): ScrollMetadata
    {
        $next = $page->nextAfter instanceof Optional ? null : $page->nextAfter;

        return new ScrollMetadata(TaskRequest::PROOFS_AFTER, null, $next, $page->after ?? 1);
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
