<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use Domain\Plugins\Dto\FindingFilter;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginFinding;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Reads the findings of a check run: a page of those a filter leaves, and how many there are by rule and by folder. The
 * database counts them, so no more findings are read than the page holds.
 */
final readonly class FindingReader
{
    /**
     * The most rules or folders counted, those with the most findings.
     */
    private const int COUNTS_LIMIT = 50;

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
     * How many findings the filter leaves.
     */
    public function countOf(PluginCheckRun $run, FindingFilter $filter): int
    {
        return $run->findings()->fitting($filter)->count();
    }

    /**
     * How many files have a finding.
     */
    public function filesIn(PluginCheckRun $run): int
    {
        return $run->findings()->distinct()->count('path');
    }

    /**
     * How many findings each rule has in what the filter leaves, the most first.
     *
     * @param  PluginCheckRun  $run
     * @param  FindingFilter  $filter
     * @return array<array-key, int>
     */
    public function countsByRule(PluginCheckRun $run, FindingFilter $filter): array
    {
        return $this->countsBy('rule', $run, $filter);
    }

    /**
     * How many findings each folder has in what the filter leaves, the most first.
     *
     * @param  PluginCheckRun  $run
     * @param  FindingFilter  $filter
     * @return array<array-key, int>
     */
    public function countsByFolder(PluginCheckRun $run, FindingFilter $filter): array
    {
        return $this->countsBy('folder', $run, $filter);
    }

    /**
     * How many findings each value of the column has, the most first.
     *
     * @param  string  $column
     * @param  PluginCheckRun  $run
     * @param  FindingFilter  $filter
     * @return array<array-key, int>
     */
    private function countsBy(string $column, PluginCheckRun $run, FindingFilter $filter): array
    {
        return $run->findings()
            ->fitting($filter)
            ->toBase()
            ->select($column)
            ->selectRaw('count(*) as findings')
            ->groupBy($column)
            ->orderByDesc('findings')
            ->orderBy($column)
            ->limit(self::COUNTS_LIMIT)
            ->pluck('findings', $column)
            ->all();
    }
}
