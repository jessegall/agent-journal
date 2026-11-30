<?php

declare(strict_types=1);

namespace App\Http\Pages\ProcessRuns;

use App\Http\Pages\ProcessRuns\Index as RunListPageData;
use App\Web\Creation\SurfaceContext;

use App\Models\Runs\PartRun;
use App\Models\Runs\ProcessRun;
use App\Processes\Data\RunRowData;
use App\Support\Layout\DeclaredLayoutData;
use App\Http\Components\Layout\LayoutPartData;
use App\Http\Components\Collection\LayoutRowData;
use App\Web\Creation\Contracts\ContextPageBuilder;
use Illuminate\Support\Collection;

/**
 * The selected project's newest runs the viewer may see as a list layout: what each ran, whether it was a
 * normal run or evidence only, its lifecycle and start, each opening its own run; a notice when there is none.
 */
final readonly class IndexBuilder implements ContextPageBuilder
{
    public function build(SurfaceContext $context): RunListPageData
    {
        return RunListPageData::build()->shown($this->content())->finish();
    }

    private function content(): DeclaredLayoutData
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
            ? LayoutPartData::build()->asNotice()->key('empty')->style('empty')->title('No run yet.')->finish()
            : LayoutPartData::build()
                ->asCollection()
                ->key('runs')
                ->style('list')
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

        return DeclaredLayoutData::build()
            ->root(
                LayoutPartData::build()
                    ->asBox()
                    ->key('runs-page')
                    ->style('stack')
                    ->children(
                        LayoutPartData::build()
                            ->asBox()
                            ->key('header')
                            ->style('header')
                            ->children(
                                LayoutPartData::build()->asText()->key('title')->value('Runs')->style('heading')->finish(),
                            )
                            ->finish(),
                        $list,
                    )
                    ->finish(),
            )
            ->finish();
    }
}
