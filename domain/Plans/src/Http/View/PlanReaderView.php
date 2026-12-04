<?php

declare(strict_types=1);

namespace Domain\Plans\Http\View;

use Domain\Plans\Data\PlanCardData;
use Domain\Plans\Data\PlanReaderData;
use Domain\Tasks\Data\TaskGraph;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The plan open in the reader: its card, the tab it was opened at, and that tab's content, the outline with its review
 * on Tasks or the task graph on Graph; the tab not open is not read.
 */
#[TypeScript]
final class PlanReaderView extends Data
{
    public function __construct(
        public readonly PlanCardData $card,
        public readonly string $tab,
        public readonly PlanReaderData|Optional $outline,
        public readonly TaskGraph|Optional $graph,
    ) {}
}
