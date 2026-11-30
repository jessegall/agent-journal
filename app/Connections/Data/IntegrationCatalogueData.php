<?php

declare(strict_types=1);

namespace App\Connections\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the Integrations page shows its owner: one card per installed integration module, the whole catalogue on every load, the owner's
 * accounts a page at a time, and the owner's Connects still under way. Nothing of another owner is read.
 */
#[TypeScript]
final class IntegrationCatalogueData extends Data
{
    /**
     * @param  list<IntegrationServiceData>  $services
     * @param  list<IntegrationAttemptData>  $attempts
     */
    public function __construct(
        #[DataCollectionOf(IntegrationServiceData::class)]
        public readonly array $services,
        public readonly IntegrationAccountListData $accounts,
        #[DataCollectionOf(IntegrationAttemptData::class)]
        public readonly array $attempts,
    ) {}
}
