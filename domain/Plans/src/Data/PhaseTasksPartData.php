<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the phase's task list part needs: the phase's number and the page of its tasks the reader asked for.
 */
#[TypeScript]
final class PhaseTasksPartData extends Data
{
    public function __construct(
        public readonly string $number,
        public readonly PhaseTaskPageData $tasks,
    ) {}
}
