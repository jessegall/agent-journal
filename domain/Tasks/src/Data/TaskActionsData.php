<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the caller may do with the task now, as the domain decides it from the task's state and the caller's grants:
 * start it, block its current run, or cancel it, with the reason when start is not offered.
 *
 * @deprecated
 */
#[TypeScript]
final class TaskActionsData extends Data
{
    /**
     * @param  bool  $offersStart  Whether Start is offered at all: a task already started or ended has nothing to start,
     *                             its state says why.
     */
    public function __construct(
        public readonly bool $offersStart,
        public readonly bool $canStart,
        public readonly bool $canBlock,
        public readonly bool $canCancel,
        public readonly bool $canFinish,
        public readonly int $runNumber,
        public readonly string|Optional $startReason = new Optional(),
    ) {}
}
