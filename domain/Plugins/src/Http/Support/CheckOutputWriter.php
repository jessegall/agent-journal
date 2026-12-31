<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\Option;
use App\Engine\Shell\Progress\ProcessProgressReader;
use Domain\Plugins\Data\StateLabelData;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginFinding;

/**
 * Writes what a check run reported as the output of its process: how many files it checked, its findings, and how it
 * ended with the reason.
 */
final readonly class CheckOutputWriter
{
    /**
     * How many findings the output names; the page of the run has them all.
     */
    private const int FINDINGS_LIMIT = 200;

    public function __construct(private RunReportReader $reports) {}

    /**
     * What the run reported so far; none before it looked at a file.
     *
     * @param  PluginCheckRun  $run
     * @return Option<string>
     */
    public function outputOf(PluginCheckRun $run): Option
    {
        $work = $run->coverage->work;
        $lines = [...self::progressOf($run), ...self::findingsOf($run), ...$work, ...$this->outcomeOf($run)];

        return Option::fromValue(implode("\n", $lines))->filter(filled(...));
    }

    /**
     * What the run is at, or how many files it judges, and how far it is; none while it does not know its files.
     *
     * @param  PluginCheckRun  $run
     * @return list<string>
     */
    private static function progressOf(PluginCheckRun $run): array
    {
        if ($run->files_total === 0) {
            return [];
        }

        $percent = intdiv($run->files_checked * 100, $run->files_total);
        $sequence = ProcessProgressReader::sequenceOf($percent);
        $label = $run->stageLabel()->orElse($run->filesLabel());

        return [$label->map(static fn (string $text): string => $text.$sequence)->getOrElse($sequence)];
    }

    /**
     * The first findings, each with its file, its line and its rule.
     *
     * @param  PluginCheckRun  $run
     * @return list<string>
     */
    private static function findingsOf(PluginCheckRun $run): array
    {
        return $run->findings()->oldest('position')->limit(self::FINDINGS_LIMIT)->get()
            ->map(static fn (PluginFinding $finding): string => rtrim(implode(' ', [
                "{$finding->path}:{$finding->line}",
                $finding->rule,
                $finding->text,
            ])))
            ->values()
            ->all();
    }

    /**
     * How the run ended, with why it fell short; nothing while it goes on.
     *
     * @param  PluginCheckRun  $run
     * @return list<string>
     */
    private function outcomeOf(PluginCheckRun $run): array
    {
        if (! $run->state->isEnded()) {
            return [];
        }

        return [StateLabelData::fromPluginCheckRun($run)->label, ...$this->reports->reasonOf($run)];
    }
}
