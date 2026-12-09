<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\Contracts\ScrollPageResolver;
use App\Http\Pages\PageDataResolver;
use Domain\Tasks\Contracts\TaskVisibility;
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
        private readonly TaskVisibility $visibility,
    ) {}

    protected function resolveValue(): TaskProofsData
    {
        $task = $this->visibility->visibleTask($this->request->targetId());
        $after = $this->request->proofsAfter();

        return TaskProofsData::fromPage($task->proofPage($after, self::PROOFS_PER_PAGE), $after);
    }

    public static function itemsField(): string
    {
        return 'proofs';
    }

    public function pagesAround(mixed $page): ScrollMetadata
    {
        $next = $page->nextAfter instanceof Optional ? null : $page->nextAfter;

        return new ScrollMetadata(TaskRequest::PROOFS_AFTER, null, $next, $page->after ?? 1);
    }
}
