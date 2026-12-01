<?php

declare(strict_types=1);

namespace App\Http\View\Processes;

use App\Models\Runs\PartRun;
use App\Models\Runs\ProcessRun;
use App\Processes\Data\RunRowData;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Runs page: the caller's newest fifty process runs, each with the operations its parts ran.
 */
#[TypeScript]
final class RunListPage extends Data
{
    private const int RUNS = 50;

    private const int PARTS = 1_000;

    /**
     * @var list<RunRowData>
     */
    #[DataCollectionOf(RunRowData::class)]
    public readonly Lazy|array $runs;

    public function __construct()
    {
        $this->runs = Lazy::closure(fn () => $this->resolveRuns());
    }

    // ----------[ Resolvers ]----------

    /**
     * @return list<RunRowData>
     */
    private function resolveRuns(): array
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
