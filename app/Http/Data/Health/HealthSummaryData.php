<?php

declare(strict_types=1);

namespace App\Http\Data\Health;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What every page shows an owner of the journal's health: the alerts, what is near its limit, and what was solved a
 * moment ago.
 */
#[TypeScript]
final class HealthSummaryData extends JournalData
{
    /**
     * @param  list<HealthAlertItemData>  $alerts  the heaviest first
     * @param  list<HealthAlertItemData>  $near
     * @param  Option<SolvedAlertData>  $solved
     * @param  string  $href  the page with every measure
     * @param  bool  $hasBar  whether an alert also stands in a bar above every page
     */
    public function __construct(
        #[DataCollectionOf(HealthAlertItemData::class)]
        public readonly array $alerts,
        #[DataCollectionOf(HealthAlertItemData::class)]
        public readonly array $near,
        public readonly Option $solved,
        public readonly string $href,
        public readonly bool $hasBar,
    ) {}
}
