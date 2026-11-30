<?php

declare(strict_types=1);

namespace App\Http\Pages\ProcessRuns;

use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Detail\DetailPage;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Notice\Enums\NoticeStyle;
use App\Http\Components\Notice\LayoutNotice;
use App\Http\Components\Text\LayoutText;
use App\Http\Pages\Page;
use App\Http\Pages\Records\Partials\ReadReceipt;
use App\Notifications\Data\ReadReceiptPartData;
use App\Processes\Data\RunOutcomeData;
use App\Processes\Data\RunOutcomeSummaryData;

/**
 * A run's outcome as its notification shows it: its label, attempt and time, never a command, path, log or output,
 * Open full run only for a reader who may read the run, and the receipt that marks the notification read.
 */
final readonly class ProcessRunsOutcome extends Page
{
    public function of(RunOutcomeData $outcome): LayoutTree
    {
        if (! $outcome->summary instanceof RunOutcomeSummaryData) {
            return DetailPage::build()->title('Run outcome')->finish()
                ->withStanding(LayoutNotice::build()
                    ->key('unavailable')
                    ->style(NoticeStyle::Status)
                    ->title('This item is unavailable')
                    ->finish())
                ->headed();
        }

        $summary = $outcome->summary;

        $page = DetailPage::build()->title('Run outcome')->finish()
            ->above(LayoutText::build()
                ->asTime()
                ->key('recorded')
                ->text('Recorded')
                ->detail($summary->completedAt)
                ->finish())
            ->withFacts(
                LayoutRowData::build()->key('outcome')->label('Outcome')->value($summary->label)->finish(),
                LayoutRowData::build()->key('attempt')->label('Attempt')->value($summary->attemptReference)->finish(),
            )
            ->withStanding(ReadReceipt::from([
                'key' => 'receipt',
                'props' => new ReadReceiptPartData('run', $outcome->runId),
            ]));

        if (! $summary->canOpenFullRun) {
            return $page->headed();
        }

        return $page->withActions(LayoutAction::build()
            ->key('open')
            ->label('Open full run')
            ->action(LayoutActionData::build()->href("/processes/runs/{$outcome->runId}")->finish())
            ->finish())
            ->headed();
    }
}
