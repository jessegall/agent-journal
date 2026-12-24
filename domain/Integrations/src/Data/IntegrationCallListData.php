<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\ListFiltersData;
use App\Http\Data\ListPagePagerData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A page of the calls of an integration, with what narrows the list.
 */
#[TypeScript]
final class IntegrationCallListData extends JournalData
{
    /**
     * @param  string  $backHref  the page of the integration
     * @param  string  $backLabel
     * @param  list<IntegrationCallLineData>  $calls
     * @param  ListFiltersData  $filters
     * @param  ListPagePagerData  $pager
     */
    public function __construct(
        public readonly string $backHref,
        public readonly string $backLabel,
        #[DataCollectionOf(IntegrationCallLineData::class)]
        public readonly array $calls,
        public readonly ListFiltersData $filters,
        public readonly ListPagePagerData $pager,
    ) {}
}
