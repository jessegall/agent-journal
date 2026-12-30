<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The colours whose names start the same.
 */
#[TypeScript]
final class SystemColourGroupData extends JournalData
{
    /**
     * @param  string  $name
     * @param  list<SystemColourData>  $colours
     */
    public function __construct(
        public readonly string $name,
        #[DataCollectionOf(SystemColourData::class)]
        public readonly array $colours,
    ) {}
}
