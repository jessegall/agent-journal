<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The corners, spaces, shadows and sizes of a design system.
 */
#[TypeScript]
final class SystemShapeData extends JournalData
{
    /**
     * @param  list<SystemMeasureData>  $corners
     * @param  list<SystemMeasureData>  $spaces
     * @param  list<SystemMeasureData>  $shadows
     * @param  list<SystemMeasureData>  $sizes
     */
    public function __construct(
        #[DataCollectionOf(SystemMeasureData::class)]
        public readonly array $corners,
        #[DataCollectionOf(SystemMeasureData::class)]
        public readonly array $spaces,
        #[DataCollectionOf(SystemMeasureData::class)]
        public readonly array $shadows,
        #[DataCollectionOf(SystemMeasureData::class)]
        public readonly array $sizes,
    ) {}
}
