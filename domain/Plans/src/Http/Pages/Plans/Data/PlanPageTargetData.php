<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans\Data;

use App\Http\Pages\ChildPages\Data\ChildPageTabData;
use Domain\Plans\Data\PlanCardData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The plan a plan page is about: its card and the tabs it opens at.
 *
 * @deprecated
 */
#[TypeScript]
final class PlanPageTargetData extends Data
{
    /**
     * @param  list<ChildPageTabData>  $tabs
     */
    public function __construct(
        public readonly PlanCardData $card,
        #[DataCollectionOf(ChildPageTabData::class)]
        public readonly array $tabs,
    ) {}
}
