<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\RunList\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Processes\Data\RunListItemData;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * The caller's newest fifty process runs, each with the operations its segments ran.
 *
 * @extends PageDataResolver<list<RunListItemData>>
 */
#[Scoped]
final class RunListItemsDataResolver extends PageDataResolver
{
    private const int RUNS = 50;

    private const int SEGMENTS = 1_000;

    /**
     * @return list<RunListItemData>
     */
    protected function resolveValue(): array
    {
        $runs = ProcessRun::query()->forActor()->limit(self::RUNS)->get();
        $segments = SegmentRun::query()->ofRuns($runs->modelKeys())->limit(self::SEGMENTS)->get();
        $operations = $segments->groupBy('process_run_id');

        $items = $runs->map(function (ProcessRun $run) use ($operations): RunListItemData {
            $runOperations = $operations->get($run->id, new Collection())->pluck('operation')->all();

            $unique = array_unique($runOperations);
            $operations = array_values($unique);

            return RunListItemData::fromRun($run, $operations);
        });

        return array_values($items->all());
    }
}
