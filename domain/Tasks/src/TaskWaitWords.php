<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\PageMemory;
use App\Engine\Domains\ResourceFilters;
use Closure;
use Domain\Tasks\Dto\TaskWaitLine;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\Waits\TaskWaitingReader;
use Illuminate\Support\Collection;
use Override;

/**
 * Gives why each of the tasks waits, in the words its page shows, by the task's id; a task that can go on has none.
 *
 * @implements ResultFormat<Collection<string, list<string>>>
 */
final readonly class TaskWaitWords implements ResultFormat
{
    public function __construct(private TaskWaitingReader $waiting, private PageMemory $page) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): Collection
    {
        /**
         * @var Collection<string, Task> $found
         */
        $found = $filters->recordsOf($query);

        $tasks = $found->values();
        $lines = $this->page->during(fn (): array => $this->waiting->linesOf($tasks));

        return new Collection($lines)->map(self::textsOf(...));
    }

    /**
     * The words of the lines.
     *
     * @param  list<TaskWaitLine>  $found
     * @return list<string>
     */
    private static function textsOf(array $found): array
    {
        return array_map(static fn (TaskWaitLine $line): string => $line->text, $found);
    }
}
