<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a newer version changed, against the version in use.
 */
#[TypeScript]
final class SystemChangesData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $summary
     * @param  int  $count
     * @param  list<SystemColourChangeData>  $colours
     * @param  list<SystemFactData>  $components
     * @param  list<RuleLineData>  $lines
     */
    public function __construct(
        public readonly string $title,
        public readonly string $summary,
        public readonly int $count,
        #[DataCollectionOf(SystemColourChangeData::class)]
        public readonly array $colours,
        #[DataCollectionOf(SystemFactData::class)]
        public readonly array $components,
        #[DataCollectionOf(RuleLineData::class)]
        public readonly array $lines,
    ) {}
}
