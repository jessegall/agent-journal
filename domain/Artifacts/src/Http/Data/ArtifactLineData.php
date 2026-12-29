<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Data\PageActionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The version a page shows: who made it, where it stands in the path and what can be done with it.
 */
#[TypeScript]
final class ArtifactLineData extends JournalData
{
    /**
     * @param  int  $version  0 for an artifact without one
     * @param  Option<string>  $madeBy
     * @param  list<BreadcrumbData>  $steps
     * @param  string  $here  the name at the end of the path
     * @param  Option<string>  $screensHref
     * @param  Option<string>  $sourceHref
     * @param  Option<PageActionData>  $bringBack  none for the newest version
     */
    public function __construct(
        public readonly int $version,
        public readonly Option $madeBy,
        #[DataCollectionOf(BreadcrumbData::class)]
        public readonly array $steps,
        public readonly string $here,
        public readonly Option $screensHref,
        public readonly Option $sourceHref,
        public readonly Option $bringBack,
    ) {}
}
