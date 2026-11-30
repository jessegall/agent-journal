<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences;

use App\Http\Components\Action\Enums\ActionStyle;
use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Collection\Enums\CollectionStyle;
use App\Http\Components\Collection\LayoutCollection;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Detail\DetailPage;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Http\Pages\Page;
use Domain\Sequences\Data\SequenceStepData;
use Domain\Sequences\Models\Sequence;

/**
 * The Sequences page with one sequence chosen, as the design's reader draws it: its name, what it is about and its
 * numbered steps, each with when it runs and when it is done.
 */
final readonly class SequencesShow extends Page
{
    public function __construct(private SequencesIndex $index) {}

    public function of(Sequence $sequence): LayoutTree
    {
        $page = DetailPage::build()->title($sequence->name)->finish();
        $summarisedPage = $sequence->summary === '' ? $page : $page->summarising($sequence->summary);

        $reader = $summarisedPage
            ->withActions(LayoutAction::build()
                ->key('edit-steps')
                ->label('Edit steps')
                ->action(
                    LayoutActionData::build()
                        ->href(route('sequences.edit', ['sequence' => $sequence->id], false))
                        ->finish(),
                )
                ->style(ActionStyle::Bordered)
                ->finish())
            ->withStanding(LayoutCollection::build()
                ->key('steps')
                ->style(CollectionStyle::List)
                ->rows($this->stepRows($sequence))
                ->finish())
            ->part();

        return $this->index->of($sequence->id, [$reader]);
    }

    /**
     * @return list<LayoutRowData>
     */
    private function stepRows(Sequence $sequence): array
    {
        return array_map(
            fn (SequenceStepData $step, int $index) => LayoutRowData::build()
                ->key($step->id)
                ->label($step->title)
                ->detail("Runs when {$step->runsWhen} · done when {$step->doneWhen}")
                ->leading(
                    [LayoutText::build()
                        ->key('number')
                        ->text((string) ($index + 1))
                        ->style(TextStyle::Muted)
                        ->finish()],
                )
                ->finish(),
            $sequence->stepList(),
            array_keys($sequence->stepList()),
        );
    }
}
