<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Domains\Journal;
use App\Engine\Options\Option;
use Domain\Plugins\Contracts\FindingTaskWriter;
use Domain\Plugins\Dto\FindingTaskMark;
use Domain\Plugins\Models\FindingTask;
use Domain\Plugins\Models\PluginCheckRun;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the tasks findings were given to agents as, and finds what makes them while the journal has tasks.
 */
#[Scoped]
final readonly class FindingTaskReader
{
    /**
     * How many of the last tasks of a project are looked at.
     */
    private const int TASKS_READ = 100;

    public function __construct(private Journal $journal) {}

    /**
     * What makes the tasks; none while nothing in the journal does.
     *
     * @return Option<FindingTaskWriter>
     */
    public function writer(): Option
    {
        $writers = $this->journal->extensions()->implementing(FindingTaskWriter::class)->make();

        return Option::fromValue(array_first($writers));
    }

    /**
     * The newest open task about each file of the project the run checked, by the path of the file.
     *
     * @param  PluginCheckRun  $run
     * @return array<string, FindingTaskMark>
     */
    public function openIn(PluginCheckRun $run): array
    {
        $made = $run->root->findingTasks()->newestOfProject($run->project_id)->limit(self::TASKS_READ)->get();

        if ($made->isEmpty()) {
            return [];
        }

        $taskIds = $made->pluck('task_id')->values()->all();
        $marks = $this->writer()->map(static fn (FindingTaskWriter $writer): array => $writer->openMarks($taskIds))->getOrElse([]);
        $open = [];

        foreach ($made as $task) {
            $open += self::marksOf($task, $marks);
        }

        return $open;
    }

    /**
     * The mark of the task under each of its files; empty when it ended.
     *
     * @param  FindingTask  $task
     * @param  array<string, FindingTaskMark>  $marks
     * @return array<string, FindingTaskMark>
     */
    private static function marksOf(FindingTask $task, array $marks): array
    {
        if (! isset($marks[$task->task_id])) {
            return [];
        }

        return array_fill_keys($task->paths, $marks[$task->task_id]);
    }
}
