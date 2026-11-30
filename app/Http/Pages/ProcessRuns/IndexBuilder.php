<?php

declare(strict_types=1);

namespace App\Http\Pages\ProcessRuns;

use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Collection\Enums\CollectionStyle;
use App\Http\Components\Collection\LayoutCollection;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Notice\Enums\NoticeStyle;
use App\Http\Components\Notice\LayoutNotice;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Http\Pages\Page;
use App\Http\Pages\ProcessRuns\Index as RunListPageData;
use App\Models\Runs\PartRun;
use App\Models\Runs\ProcessRun;
use App\Processes\Data\RunRowData;
use App\Web\Creation\Contracts\ContextPageBuilder;
use App\Web\Creation\SurfaceContext;
use Illuminate\Support\Collection;

/**
 * The selected project's newest runs the viewer may see as a list layout: what each ran, whether it was a
 * normal run or evidence only, its lifecycle and start, each opening its own run; a notice when there is none.
 */
final readonly class IndexBuilder extends Page implements ContextPageBuilder
{
    public function build(SurfaceContext $context): RunListPageData
    {
        return RunListPageData::build()->shown($this->content())->finish();
    }

    private function content(): LayoutTree
    {
        $runs = ProcessRun::query()->forActor()->limit(50)->get();

        $operations = PartRun::query()
            ->ofRuns($runs->modelKeys())
            ->limit(1_000)
            ->get()
            ->groupBy('process_run_id');

        $rows = array_values($runs->map(fn (ProcessRun $run) => RunRowData::fromRun(
            $run,
            array_values(array_unique($operations->get($run->id, new Collection())->pluck('operation')->all())),
        ))->all());

        $list = $rows === []
            ? LayoutNotice::build()->key('empty')->style(NoticeStyle::Empty)->title('No run yet.')->finish()
            : LayoutCollection::build()
                ->key('runs')
                ->style(CollectionStyle::List)
                ->rows(
                    array_map(fn (RunRowData $run) => LayoutRowData::build()
                        ->key($run->id)
                        ->label("Run {$run->id}")
                        ->value($run->lifecycle)
                        ->detail(
                            implode(' · ', [
                                implode(', ', $run->operations),
                                $run->mode === 'evidence' ? 'evidence only' : 'normal',
                                "started {$run->startedAt}",
                            ]),
                        )
                        ->href("/processes/runs/{$run->id}")
                        ->finish(), $rows),
                )
                ->finish();

        return LayoutTree::build()
            ->root(
                LayoutBox::build()
                    ->key('runs-page')
                    ->style(BoxStyle::Stack)
                    ->children(
                        LayoutBox::build()
                            ->key('header')
                            ->style(BoxStyle::Header)
                            ->children(
                                LayoutText::build()->key('title')->text('Runs')->style(TextStyle::Heading)->finish(),
                            )
                            ->finish(),
                        $list,
                    )
                    ->finish(),
            )
            ->finish();
    }
}
