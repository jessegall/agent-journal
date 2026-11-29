<?php

declare(strict_types=1);

namespace App\Http\Pages\Integrations;

use App\Connections\Data\IntegrationAccountListData;
use App\Connections\Data\IntegrationAttemptData;
use App\Connections\Data\IntegrationServiceData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Integrations page: one card per installed integration module, the whole catalogue on every load, the owner's
 * accounts a page at a time, and the owner's Connects still under way. Nothing of another owner is read.
 */
#[TypeScript]
final class IntegrationPageData extends Data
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
