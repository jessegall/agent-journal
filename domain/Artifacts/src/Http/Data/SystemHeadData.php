<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The tabs of the page of a design system and the version they show.
 */
#[TypeScript]
final class SystemHeadData extends JournalData
{
    /**
     * @param  list<SystemTabData>  $tabs
     * @param  string  $versionLine
     */
    public function __construct(
        #[DataCollectionOf(SystemTabData::class)]
        public readonly array $tabs,
        public readonly string $versionLine,
    ) {}
}
