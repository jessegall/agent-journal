<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use Domain\Plugins\Data\GiveFindingsData;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginFinding;
use Illuminate\Support\Collection;

/**
 * Reads the findings that are given to an agent: those of the filter, or of them only the picked ones.
 */
final readonly class GivenFindingReader
{
    /**
     * The most findings given at once.
     */
    private const int FINDINGS_LIMIT = 25_000;

    /**
     * The most files that become a task of their own.
     */
    public const int TASKS_LIMIT = 20;

    /**
     * The findings, by file and line; refused when none is left, or when their files would become too many tasks.
     *
     * @param  PluginCheckRun  $run
     * @param  GiveFindingsData  $data
     * @return Collection<int, PluginFinding>
     */
    public function read(PluginCheckRun $run, GiveFindingsData $data): Collection
    {
        $query = $run->findings()->fitting($data->filter());

        if ($data->isPicked()) {
            $query->picked($data->paths, $data->findings);
        }

        $findings = $query->byPlace()->limit(self::FINDINGS_LIMIT)->select(['rule', 'path', 'line'])->inParts()->collect();

        if ($findings->isEmpty()) {
            throw PluginRefused::noFindings();
        }

        if ($data->isPerFile && $findings->pluck('path')->unique()->count() > self::TASKS_LIMIT) {
            throw PluginRefused::tooManyTasks(self::TASKS_LIMIT);
        }

        return $findings;
    }
}
