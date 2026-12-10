<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use App\Deprecated\Processes\Enums\LifecycleStatus;
use App\Deprecated\Processes\Enums\RunMode;
use App\Deprecated\Processes\Models\ProcessRun;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One run in the runs list: its operations, whether it is a normal run or evidence only, and its lifecycle.
 *
 * @deprecated
 */
#[TypeScript]
final class RunListItemData extends Data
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
        $runResource = $run->asResource();

        return self::from([
            'id' => $runResource->id,
            'mode' => $runResource->mode,
            'lifecycle' => $runResource->lifecycle,
            'operations' => $operations,
            'startedAt' => $runResource->startedAt ?? $runResource->createdAt,
        ]);
    }
}
