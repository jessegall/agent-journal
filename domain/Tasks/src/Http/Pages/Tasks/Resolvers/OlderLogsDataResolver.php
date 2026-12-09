<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\Contracts\ScrollPageResolver;
use App\Http\Pages\PageDataResolver;
use Domain\Tasks\Data\TaskStreamPageData;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Http\Support\TaskLogStream;
use Illuminate\Container\Attributes\Scoped;
use Inertia\ScrollMetadata;

/**
 * @extends PageDataResolver<TaskStreamPageData>
 *
 * @implements ScrollPageResolver<TaskStreamPageData>
 */
#[Scoped]
final class OlderLogsDataResolver extends PageDataResolver implements ScrollPageResolver
{
    public function __construct(
        private readonly TaskRequest $request,
        private readonly TaskLogsDataResolver $newest,
        private readonly TaskLogStream $stream,
    ) {}

    protected function resolveValue(): TaskStreamPageData
    {
        $before = $this->request->logsBefore();

        if (! $this->hasCursor($before)) {
            return TaskStreamPageData::from([
                'before' => '',
                'entries' => [],
                'olderBefore' => $this->newest->resolve()->newest->olderBefore,
            ]);
        }

        return $this->stream->page($this->request->targetId(), $before);
    }

    public static function itemsField(): string
    {
        return 'entries';
    }

    public function pagesAround(mixed $page): ScrollMetadata
    {
        $previousPage = is_string($page->olderBefore) ? $page->olderBefore : null;
        $currentPage = $page->before === '' ? 1 : $page->before;

        return new ScrollMetadata(TaskRequest::LOGS_BEFORE, previousPage: $previousPage, currentPage: $currentPage);
    }

    /**
     * @phpstan-assert-if-true !'' $before
     */
    private function hasCursor(string $before): bool
    {
        return $before !== '';
    }
}
