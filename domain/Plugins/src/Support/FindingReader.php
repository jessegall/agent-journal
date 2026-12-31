<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Domains\QueryLimit;
use App\Engine\Options\Option;
use Domain\Plugins\Dto\FindingFile;
use Domain\Plugins\Dto\FindingFilter;
use Domain\Plugins\Dto\FindingGroup;
use Domain\Plugins\Dto\FindingSum;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginFinding;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Reads the findings of a check run: a page of those a filter leaves, how many there are by rule and by folder, and the
 * files they are in. The database counts them, so no more findings are read than are shown.
 */
#[Scoped]
final readonly class FindingReader
{
    /**
     * The order that puts the fullest file first.
     */
    private const string FULLEST_QUERY = 'count(*) desc, path';

    /**
     * The order that keeps the files of a folder together, the fullest folder first.
     */
    private const string BY_FOLDER_QUERY = 'sum(count(*)) over (partition by folder) desc, folder, count(*) desc, path';

    /**
     * The most rules or folders counted, those with the most findings.
     */
    private const int COUNTS_LIMIT = 250;

    /**
     * One page of the findings the filter leaves, by file and line.
     *
     * @param  PluginCheckRun  $run
     * @param  FindingFilter  $filter
     * @param  int  $page
     * @param  int  $size
     * @return LengthAwarePaginator<int, PluginFinding>
     */
    public function pageOf(PluginCheckRun $run, FindingFilter $filter, int $page, int $size): LengthAwarePaginator
    {
        return $run->findings()->fitting($filter)->byPlace()->paginate($size, page: $page);
    }

    /**
     * The first findings the filter leaves, by file and line, at most as many as the limit.
     *
     * @param  PluginCheckRun  $run
     * @param  FindingFilter  $filter
     * @param  int  $limit
     * @return Collection<int, PluginFinding>
     */
    public function firstOf(PluginCheckRun $run, FindingFilter $filter, int $limit): Collection
    {
        return $run->findings()->fitting($filter)->byPlace()->limit($limit)->get();
    }

    /**
     * How many findings the filter leaves, and in how many files.
     */
    public function sumOf(PluginCheckRun $run, FindingFilter $filter): FindingSum
    {
        $sum = $run->findings()->fitting($filter)->toBase()
            ->selectRaw('count(*) as findings')
            ->selectRaw('count(distinct path) as files')
            ->selectRaw('count(*) filter (where is_new) as added')
            ->first();

        return new FindingSum((int) $sum?->findings, (int) $sum?->files, (int) $sum?->added);
    }

    /**
     * What the filter leaves by rule, the one with the most findings first.
     *
     * @param  PluginCheckRun  $run
     * @param  FindingFilter  $filter
     * @return list<FindingGroup>
     */
    public function byRule(PluginCheckRun $run, FindingFilter $filter): array
    {
        return $this->groupsBy('rule', $run, $filter);
    }

    /**
     * What the filter leaves by folder, the one with the most findings first.
     *
     * @param  PluginCheckRun  $run
     * @param  FindingFilter  $filter
     * @return list<FindingGroup>
     */
    public function byFolder(PluginCheckRun $run, FindingFilter $filter): array
    {
        return $this->groupsBy('folder', $run, $filter);
    }

    /**
     * The files with the most findings the filter leaves, at most as many as the limit.
     *
     * @param  PluginCheckRun  $run
     * @param  FindingFilter  $filter
     * @param  int  $limit
     * @return list<FindingFile>
     */
    public function fullestFiles(PluginCheckRun $run, FindingFilter $filter, int $limit): array
    {
        return $this->filesOf($run, $filter, $limit, self::FULLEST_QUERY);
    }

    /**
     * The files the filter leaves findings in by folder, the fullest folder first and in it the fullest file, at most as
     * many as the limit.
     *
     * @param  PluginCheckRun  $run
     * @param  FindingFilter  $filter
     * @param  int  $limit
     * @return list<FindingFile>
     */
    public function filesByFolder(PluginCheckRun $run, FindingFilter $filter, int $limit): array
    {
        return $this->filesOf($run, $filter, $limit, self::BY_FOLDER_QUERY);
    }

    /**
     * The finding of the run with the id; none when the run has no such one.
     *
     * @param  PluginCheckRun  $run
     * @param  string  $findingId
     * @return Option<PluginFinding>
     */
    public function findingOf(PluginCheckRun $run, string $findingId): Option
    {
        return $run->findings()->whereKey($findingId)->option();
    }

    /**
     * How many findings each value of the column has, the most first.
     *
     * @param  string  $column
     * @param  PluginCheckRun  $run
     * @param  FindingFilter  $filter
     * @return list<FindingGroup>
     */
    private function groupsBy(string $column, PluginCheckRun $run, FindingFilter $filter): array
    {
        return $run->findings()
            ->fitting($filter)
            ->toBase()
            ->select("{$column} as name")
            ->selectRaw('count(*) as findings')
            ->selectRaw('count(distinct path) as files')
            ->selectRaw('count(*) filter (where is_new) as added')
            ->groupBy($column)
            ->orderByDesc('findings')
            ->orderBy($column)
            ->limit(self::COUNTS_LIMIT)
            ->get()
            ->map(static fn (object $group): FindingGroup => new FindingGroup(
                (string) $group->name,
                (int) $group->findings,
                (int) $group->files,
                (int) $group->added,
            ))
            ->values()
            ->all();
    }

    /**
     * The files in the order, each with its findings counted by rule.
     *
     * @param  PluginCheckRun  $run
     * @param  FindingFilter  $filter
     * @param  int  $limit
     * @param  literal-string  $order
     * @return list<FindingFile>
     */
    private function filesOf(PluginCheckRun $run, FindingFilter $filter, int $limit, string $order): array
    {
        $files = $run->findings()
            ->fitting($filter)
            ->toBase()
            ->select(['path', 'folder'])
            ->selectRaw('count(*) as findings')
            ->selectRaw('(array_agg(id order by line, position))[1] as first_id')
            ->groupBy('path', 'folder')
            ->orderByRaw($order)
            ->lazy(QueryLimit::RECORD_LIMIT)
            ->take($limit)
            ->collect();

        $rules = $this->rulesIn($run, $filter, $files->pluck('path')->values()->all());

        return $files
            ->map(static fn (object $file): FindingFile => new FindingFile(
                (string) $file->path,
                (string) $file->folder,
                (int) $file->findings,
                $rules[$file->path] ?? [],
                (string) $file->first_id,
            ))
            ->values()
            ->all();
    }

    /**
     * How many findings of each rule the files have, by path.
     *
     * @param  PluginCheckRun  $run
     * @param  FindingFilter  $filter
     * @param  list<string>  $paths
     * @return array<string, array<array-key, int>>
     */
    private function rulesIn(PluginCheckRun $run, FindingFilter $filter, array $paths): array
    {
        $counts = $run->findings()
            ->fitting($filter)
            ->whereIn('path', $paths)
            ->toBase()
            ->select(['path', 'rule'])
            ->selectRaw('count(*) as findings')
            ->groupBy('path', 'rule')
            ->orderByDesc('findings')
            ->orderBy('rule')
            ->orderBy('path')
            ->lazy(QueryLimit::RECORD_LIMIT);

        $rules = [];

        foreach ($counts as $count) {
            $rules[(string) $count->path][(string) $count->rule] = (int) $count->findings;
        }

        return $rules;
    }
}
