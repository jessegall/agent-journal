<?php

declare(strict_types=1);

namespace Domain\Plugins\Dashboards;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Data\DashboardHistoryData;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginFinding;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Projects\Contracts\ProjectsApi;

/**
 * Builds what the command of a dashboard gets to read: the name of the project, the newest result of its check and the
 * numbers its earlier dashboards kept.
 */
final readonly class DashboardInputBuilder
{
    /**
     * The most findings a command gets, the first of them by file.
     */
    private const int FINDINGS_LIMIT = 20_000;

    public function __construct(private ProjectsApi $projects) {}

    /**
     * The input of the command.
     *
     * @param  ProjectPlugin  $choice
     * @param  Option<PluginCheckRun>  $run  none for a project that was never checked
     * @return array<string, mixed>
     */
    public function inputFor(ProjectPlugin $choice, Option $run = new None()): array
    {
        $project = $this->projects->findById($choice->project_id);
        $history = $choice->dashboard->kept_numbers ?? DashboardHistoryData::from();

        return [
            'project' => $project->map(static fn (object $found): string => $found->name)->getOrElse(null),
            'check' => $run->map(self::resultOf(...))->getOrElse(null),
            'kept' => (object) $history->numbers,
        ];
    }

    /**
     * The result of a check, with each finding.
     *
     * @param  PluginCheckRun  $run
     * @return array<string, mixed>
     */
    private static function resultOf(PluginCheckRun $run): array
    {
        $findings = $run->findings()->orderBy('position')->limit(self::FINDINGS_LIMIT)->inParts();

        return [
            'endedAt' => $run->ended_at?->toIso8601String(),
            'files' => $run->files_checked,
            'findings' => $findings->map(static fn (PluginFinding $finding): array => [
                'rule' => $finding->rule,
                'path' => $finding->path,
                'line' => $finding->line,
                'text' => $finding->text,
                'isNew' => $finding->is_new === true,
            ])->all(),
        ];
    }
}
