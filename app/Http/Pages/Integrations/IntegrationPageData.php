<?php

declare(strict_types=1);

namespace App\Http\Pages\Integrations;

use App\Connections\Data\IntegrationServiceData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Integrations page: one card per installed integration module, the whole catalogue on every load. The owner's
 * accounts and attempts join it with the connection phases.
 */
#[TypeScript]
final class IntegrationPageData extends Data
{
    /**
     * @param  list<IntegrationServiceData>  $services
     */
    public function __construct(
        #[DataCollectionOf(IntegrationServiceData::class)]
        public readonly array $services,
    ) {}
}
