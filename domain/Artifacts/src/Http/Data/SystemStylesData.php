<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The colours, type and shape of a design system.
 */
#[TypeScript]
final class SystemStylesData extends JournalData
{
    /**
     * @param  list<SystemThemeData>  $themes
     * @param  list<SystemColourGroupData>  $groups
     * @param  Option<SystemTypeData>  $type
     * @param  Option<SystemShapeData>  $shape
     */
    public function __construct(
        #[DataCollectionOf(SystemThemeData::class)]
        public readonly array $themes,
        #[DataCollectionOf(SystemColourGroupData::class)]
        public readonly array $groups,
        public readonly Option $type,
        public readonly Option $shape,
    ) {}
}
