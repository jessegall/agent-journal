<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\SequenceRuns;

use App\Http\Components\Collection\Enums\CollectionStyle;
use App\Http\Components\Collection\LayoutCollection;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Detail\DetailPage;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Http\Pages\Page;
use Domain\Sequences\Enums\SequenceRunStatus;
use Domain\Sequences\Models\SequenceRun;

/**
 * One sequence run's page: its name and state, and its steps in order as a timeline. While the run is running its
 * current step is marked and the steps before it are done; a finished or cancelled run shows its steps with its
 * terminal state and no current step.
 */
final readonly class SequenceRunsShow extends Page
{
    public function of(SequenceRun $run): LayoutTree
    {
        return $this->detailOf($run)->layout();
    }

    /**
     * The run's reader, to stand beside the runs list.
     */
    public function part(SequenceRun $run): Component
    {
        return $this->detailOf($run)->part();
    }

    private function detailOf(SequenceRun $run): DetailPage
    {
        $isRunning = $run->status === SequenceRunStatus::Running;
        $steps = [];

        foreach ($run->steps as $index => $title) {
            $position = $index + 1;
            $isCurrent = $isRunning && $position === $run->current_step;

            $steps[] = LayoutRowData::build()
                ->key((string) $position)
                ->label($title)
                ->isCurrent($isCurrent)
                ->leading(
                    [LayoutText::build()
                        ->key('position')
                        ->text((string) $position)
                        ->style(TextStyle::Muted)
                        ->finish()],
                )
                ->trailing([$this->markOf($position, $run->current_step, $run->status)])
                ->finish();
        }

        return DetailPage::build()->title($run->name)->finish()
            ->above(LayoutText::build()
                ->key('label')
                ->text("sequence run {$run->number}")
                ->style(TextStyle::Code)
                ->finish())
            ->withFacts(LayoutRowData::build()
                ->key('state')
                ->label('State')
                ->value(ucfirst($run->status->value))
                ->finish())
            ->withStanding(LayoutCollection::build()
                ->key('steps')
                ->style(CollectionStyle::List)
                ->rows($steps)
                ->finish());
    }

    private function markOf(int $position, int $current, SequenceRunStatus $status): Component
    {
        if ($status !== SequenceRunStatus::Running) {
            return LayoutText::build()
                ->key('mark')
                ->text($status === SequenceRunStatus::Finished ? 'Done' : 'Not done')
                ->style(TextStyle::Muted)
                ->finish();
        }

        return match (true) {
            $position === $current => LayoutText::build()
                ->key('mark')
                ->text('Current')
                ->style(TextStyle::Chip)
                ->finish(),
            $position < $current => LayoutText::build()
                ->key('mark')
                ->text('Done')
                ->style(TextStyle::Muted)
                ->finish(),
            default => LayoutText::build()->key('mark')->text('Waiting')->style(TextStyle::Muted)->finish(),
        };
    }
}
