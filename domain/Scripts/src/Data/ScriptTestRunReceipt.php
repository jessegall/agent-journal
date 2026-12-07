<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * What running a script test answers and keeps as its receipt: the run, its working version and each step's result.
 */
final class ScriptTestRunReceipt extends Data
{
    /**
     * @param  list<ScriptTestResult>  $results
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $workingVersion,
        public readonly bool $isCancelled,
        #[DataCollectionOf(ScriptTestResult::class)]
        public readonly array $results,
    ) {}
}
