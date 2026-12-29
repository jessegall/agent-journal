<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Options\Option;
use Domain\Plugins\Dto\FindingFilter;
use Domain\Plugins\Dto\FindingStep;
use Domain\Plugins\Models\PluginCheckRun;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Walks through the findings a filter leaves one by one: the file with the most of them first, and in it from the first
 * line to the last.
 */
final readonly class FindingWalk
{
    /**
     * The order of the walk, as the database reads it.
     */
    private const string ORDER_QUERY = 'over (order by in_file desc, path, line, position)';

    public function __construct(private Connection $database) {}

    /**
     * Where the finding stands in the walk; none when the filter leaves it out.
     *
     * @param  PluginCheckRun  $run
     * @param  FindingFilter  $filter
     * @param  string  $findingId
     * @return Option<FindingStep>
     */
    public function stepAt(PluginCheckRun $run, FindingFilter $filter, string $findingId): Option
    {
        $walk = $this->walkOf($run, $filter);

        /**
         * @var object{id: string, path: string, step: int, total: int, previous_id: ?string, next_id: ?string}|null $found
         */
        $found = $this->database->query()->fromSub(clone $walk, 'walk')->where('id', $findingId)->first();

        return Option::fromValue($found)->map(fn (object $at): FindingStep => new FindingStep(
            $at->step,
            $at->total,
            Option::fromValue($at->previous_id),
            Option::fromValue($at->next_id),
            $this->nextFileAfter($walk, $at->step, $at->path),
        ));
    }

    /**
     * The first finding of the file after the one with the path; none in the last file.
     *
     * @param  Builder  $walk
     * @param  int  $step
     * @param  string  $path
     * @return Option<string>
     */
    private function nextFileAfter(Builder $walk, int $step, string $path): Option
    {
        $next = $this->database->query()
            ->fromSub($walk, 'walk')
            ->where('step', '>', $step)
            ->where('path', '!=', $path)
            ->orderBy('step')
            ->value('id');

        return Option::fromValue($next);
    }

    /**
     * Every finding the filter leaves, with its step in the walk and the ones beside it.
     */
    private function walkOf(PluginCheckRun $run, FindingFilter $filter): Builder
    {
        $counted = $run->findings()->fitting($filter)->toBase()
            ->select(['id', 'path', 'line', 'position'])
            ->selectRaw('count(*) over (partition by path) as in_file');

        return $this->database->query()
            ->fromSub($counted, 'counted')
            ->select(['id', 'path'])
            ->selectRaw('count(*) over () as total')
            ->selectRaw('row_number() '.self::ORDER_QUERY.' as step')
            ->selectRaw('lag(id) '.self::ORDER_QUERY.' as previous_id')
            ->selectRaw('lead(id) '.self::ORDER_QUERY.' as next_id');
    }
}
