<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\GiveFindings;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Dto\FindingTaskDraft;
use Domain\Plugins\Data\GiveFindingsData;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\FindingTask;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginFinding;
use Domain\Plugins\Support\FindingBriefWriter;
use Domain\Plugins\Support\FindingTaskReader;
use Domain\Plugins\Support\GivenFindingReader;
use Illuminate\Support\Collection;

/**
 * Makes the tasks, each with the files, the lines and the repair of its rules, and keeps which files they are about.
 */
#[Handles(GiveFindingsCommand::class)]
final readonly class GiveFindingsHandler extends CommandHandler
{
    public function __construct(
        private GivenFindingReader $given,
        private FindingTaskReader $tasks,
        private FindingBriefWriter $briefs,
    ) {}

    /**
     * Makes the tasks; refused when no finding is left or the tasks are off.
     */
    public function handle(GiveFindingsCommand $command, PluginCheckRun $run): PluginCheckRun
    {
        $data = $command->data;
        $findings = $this->given->read($run, $data);

        if (! $data->isPerFile) {
            $this->write($run, $data, $data->title, $findings);

            return $run;
        }

        foreach ($findings->groupBy('path') as $path => $inFile) {
            $this->write($run, $data, $this->briefs->titleOf($data->title, (string) $path), $inFile);
        }

        return $run;
    }

    /**
     * Makes one task of the findings.
     *
     * @param  PluginCheckRun  $run
     * @param  GiveFindingsData  $data
     * @param  string  $title
     * @param  Collection<int, PluginFinding>  $findings
     */
    private function write(PluginCheckRun $run, GiveFindingsData $data, string $title, Collection $findings): void
    {
        $brief = $this->briefs->briefOf($run, $findings);
        $writer = $this->tasks->writer()->getOrThrow(PluginRefused::tasksOff());
        $taskId = $writer->write(new FindingTaskDraft($title, $brief, $data->agent, $run->project_id));

        FindingTask::createFor($run, $taskId, $findings->pluck('path')->unique()->values()->all());
    }
}
