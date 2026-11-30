<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\SequenceRuns;

use App\Actors\Contracts\ActorLabels;
use App\Http\Components\Collection\Enums\CollectionStyle;
use App\Http\Components\Collection\LayoutCollection;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Detail\LayoutBackData;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\List\EmptyListState;
use App\Http\Components\List\ListPage;
use App\Http\Components\List\ListPaging;
use App\Http\Components\Text\Enums\BadgeTone;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Http\Pages\Page;
use App\Support\ActorReference;
use Domain\Sequences\Enums\SequenceRunStatus;
use Domain\Sequences\Http\Pages\SequenceTabBar;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Values\SequenceRunPage;

/**
 * The runs list: one actor's runs, newest first and numbered by page, with the actors to choose from above them and
 * the chosen run's reader beside them.
 */
final readonly class SequenceRunsIndex extends Page
{
    private const string EMPTY_TEXT = 'No sequence runs for this actor.';

    public function __construct(private ActorLabels $labels, private SequenceTabBar $views) {}

    /**
     * @param  list<ActorReference>  $followers
     * @param  list<Component>  $reader  the chosen run's reader, none for the list address
     */
    public function of(
        array $followers,
        ActorReference $follower,
        SequenceRunPage $runs,
        string $chosenRunId = '',
        array $reader = [],
    ): LayoutTree {
        $query = [
            'actor' => $follower->text(),
            'page' => $runs->page->number,
        ];

        return ListPage::build()
            ->title('Runs')
            ->rows($runs->runs, fn (SequenceRun $run) => $this->rowOf($run, $query, $chosenRunId))
            ->empty(EmptyListState::build()->title(self::EMPTY_TEXT)->finish())
            ->counting($runs->total)
            ->withViews(...$this->views->of(true))
            ->filteredBy($this->choicesOf($followers, $follower))
            ->paged(ListPaging::build()->page($runs->page->number)->lastPage($runs->lastPage())->finish())
            ->withReader(LayoutBackData::build()
                ->href(route('sequences.runs', $query, false))
                ->label('Runs')
                ->finish(), ...$reader)
            ->finish();
    }

    /**
     * The list when no actor follows a run yet.
     */
    public function none(): LayoutTree
    {
        return ListPage::build()
            ->title('Runs')
            ->rows([], static fn (LayoutRowData $row): LayoutRowData => $row)
            ->empty(EmptyListState::build()->title(self::EMPTY_TEXT)->finish())
            ->counting(0)
            ->withViews(...$this->views->of(true))
            ->withReader(LayoutBackData::build()
                ->href(route('sequences.runs', [], false))
                ->label('Runs')
                ->finish())
            ->finish();
    }

    /**
     * @param  array<string, string|int>  $query
     */
    private function rowOf(SequenceRun $run, array $query, string $chosenRunId): LayoutRowData
    {
        $mark = $run->status === SequenceRunStatus::Running
            ? LayoutText::build()
                ->key('step')
                ->text($run->stepLine($run->current_step))
                ->style(TextStyle::Chip)
                ->finish()
            : LayoutText::build()
                ->asBadge()
                ->key('state')
                ->text(ucfirst($run->status->value))
                ->tone(BadgeTone::Quiet)
                ->finish();

        return LayoutRowData::build()
            ->key($run->id)
            ->label("Run {$run->number}")
            ->detail($run->name)
            ->href(route('sequences.run', ['run' => $run->number, ...$query], false))
            ->isCurrent($run->id === $chosenRunId)
            ->trailing([$mark])
            ->finish();
    }

    /**
     * @param  list<ActorReference>  $followers
     */
    private function choicesOf(array $followers, ActorReference $chosen): Component
    {
        $labels = $this->labels->labelsFor($followers);

        return LayoutCollection::build()
            ->key('actors')
            ->style(CollectionStyle::Choices)
            ->rows(
                array_map(
                    fn (ActorReference $follower) => LayoutRowData::build()
                        ->key($follower->text())
                        ->label($labels->nameOf($follower) ?? $follower->text())
                        ->query(['actor' => $follower->text(), 'page' => ''])
                        ->isCurrent($follower->text() === $chosen->text())
                        ->finish(),
                    $followers,
                ),
            )
            ->finish();
    }
}
