<?php

declare(strict_types=1);

namespace Domain\Plans\Http\View;

use Domain\Plans\Data\PlanCardData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One plan in the list: its card, and its project's label where the list names one.
 */
#[TypeScript]
final class PlanRow extends Data
{
    public function __construct(
        public readonly PlanCardData $card,
        public readonly string|null $project,
    ) {}
}
