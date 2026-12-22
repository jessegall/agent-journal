<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What reading a list of plugins gave: the releases it names, or why it was refused.
 */
#[TypeScript]
final class PluginListingData extends JournalData
{
    /**
     * @param  list<PluginOfferData>  $offers
     * @param  Option<PluginRefusalData>  $refusal
     */
    public function __construct(
        #[DataCollectionOf(PluginOfferData::class)]
        public readonly array $offers,
        public readonly Option $refusal,
    ) {}
}
