<?php

declare(strict_types=1);

namespace App\Http\Pages\ProcessRuns;

use App\Http\Pages\Page;

use App\Notifications\Data\ReadReceiptPartData;
use App\Processes\Data\RunOutcomeData;
use App\Processes\Data\RunOutcomeSummaryData;
use App\Support\Layout\DeclaredLayoutData;
use App\Http\Components\Detail\DetailPage;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Native\LayoutNativeData;
use App\Http\Components\Layout\LayoutPartData;
use App\Http\Components\Collection\LayoutRowData;

/**
 * A run's outcome as its notification shows it: its label, attempt and time, never a command, path, log or output,
 * Open full run only for a reader who may read the run, and the receipt that marks the notification read.
 */
final readonly class ProcessRunsOutcome extends Page
{
    public function of(RunOutcomeData $outcome): DeclaredLayoutData
    {
        if (! $outcome->summary instanceof RunOutcomeSummaryData) {
            return DetailPage::build()->title('Run outcome')->finish()
                ->withStanding(LayoutPartData::build()
                    ->asNotice()
                    ->key('unavailable')
                    ->style('status')
                    ->text('This item is unavailable')
                    ->finish())
                ->headed();
        }

        $summary = $outcome->summary;

        $page = DetailPage::build()->title('Run outcome')->finish()
            ->above(LayoutPartData::build()
                ->asTime()
                ->key('recorded')
                ->label('Recorded')
                ->detail($summary->completedAt)
                ->finish())
            ->withFacts(
                LayoutRowData::build()->key('outcome')->label('Outcome')->value($summary->label)->finish(),
                LayoutRowData::build()->key('attempt')->label('Attempt')->value($summary->attemptReference)->finish(),
            )
            ->withStanding(LayoutPartData::build()
                ->asNative()
                ->key('receipt')
                ->native(LayoutNativeData::build()
                    ->component('web/ReadReceipt')
                    ->props(new ReadReceiptPartData('run', $outcome->runId))
                    ->finish())
                ->finish());

        if (! $summary->canOpenFullRun) {
            return $page->headed();
        }

        return $page->withActions(LayoutPartData::build()
            ->asAction()
            ->key('open')
            ->label('Open full run')
            ->action(LayoutActionData::build()->href("/processes/runs/{$outcome->runId}")->finish())
            ->finish())
            ->headed();
    }
}
