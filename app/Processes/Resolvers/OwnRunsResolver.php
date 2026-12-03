<?php

declare(strict_types=1);

namespace App\Processes\Resolvers;

use App\Http\Pages\Resolver;
use App\Processes\Data\RunRowData;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessRun;
use Illuminate\Support\Collection;

/**
 * The caller's newest fifty process runs, each with the operations its parts ran.
 *
 * @extends Resolver<list<RunRowData>>
 */
final class OwnRunsResolver extends Resolver
{
    private const int RUNS = 50;

    private const int PARTS = 1_000;

    /**
     * @return list<RunRowData>
     */
    public function resolve(): array
    {
        $runs = ProcessRun::query()->forActor()->limit(self::RUNS)->get();
        $parts = PartRun::query()->ofRuns($runs->modelKeys())->limit(self::PARTS)->get();
        $operations = $parts->groupBy('process_run_id');

        return array_values($runs->map(fn (ProcessRun $run) => RunRowData::fromRun(
            $run,
            array_values(array_unique($operations->get($run->id, new Collection())->pluck('operation')->all())),
        ))->all());
    }
}
