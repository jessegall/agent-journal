<?php

declare(strict_types=1);

namespace App\Processes\Resources;

use App\Processes\Enums\LifecycleStatus;
use App\Processes\Enums\RunMode;
use App\Processes\Models\ProcessRun;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One run in the runs list: its operations, whether it is a normal run or evidence only, and its lifecycle.
 */
#[TypeScript]
final class RunRowData extends Resource
{
    /**
     * @param  list<string>  $operations
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly RunMode $mode,
        public readonly LifecycleStatus $lifecycle,
        public readonly array $operations,
        public readonly CarbonImmutable $startedAt,
    ) {}

    /**
     * @param  list<string>  $operations
     */
    public static function fromRun(ProcessRun $run, array $operations): self
    {
        return self::from([
            'id' => $run->id,
            'mode' => $run->mode,
            'lifecycle' => $run->lifecycle,
            'operations' => $operations,
            'startedAt' => $run->started_at ?? $run->created_at,
        ]);
    }
}
