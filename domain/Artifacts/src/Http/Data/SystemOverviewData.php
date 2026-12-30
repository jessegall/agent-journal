<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the first tab of a design system shows: how it looks.
 */
#[TypeScript]
final class SystemOverviewData extends JournalData
{
    /**
     * @param  string  $name
     * @param  Option<string>  $tagline
     * @param  list<SystemLookData>  $looks
     * @param  list<SystemTileData>  $tiles
     * @param  list<SystemTileData>  $samples
     * @param  Option<SystemTypeData>  $type
     * @param  Option<SystemShapeData>  $shape
     * @param  list<SystemFactData>  $uses
     * @param  list<SystemFactData>  $contents
     */
    public function __construct(
        public readonly string $name,
        public readonly Option $tagline,
        #[DataCollectionOf(SystemLookData::class)]
        public readonly array $looks,
        #[DataCollectionOf(SystemTileData::class)]
        public readonly array $tiles,
        #[DataCollectionOf(SystemTileData::class)]
        public readonly array $samples,
        public readonly Option $type,
        public readonly Option $shape,
        #[DataCollectionOf(SystemFactData::class)]
        public readonly array $uses,
        #[DataCollectionOf(SystemFactData::class)]
        public readonly array $contents,
    ) {}
}
