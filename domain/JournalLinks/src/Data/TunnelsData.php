<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the page Tunnels shows: the public address, the services that can give one, and what uses it.
 */
#[TypeScript]
final class TunnelsData extends JournalData
{
    /**
     * @param  PublicAddressData  $address
     * @param  list<TunnelServiceData>  $services  empty for a journal with a public address of its own
     * @param  list<AddressUseData>  $uses
     * @param  list<PageActionData>  $offers  turns each service on; empty while one is on or none is needed
     * @param  list<PageActionData>  $disabled  leads to each service that is off among the integrations
     */
    public function __construct(
        public readonly PublicAddressData $address,
        #[DataCollectionOf(TunnelServiceData::class)]
        public readonly array $services,
        #[DataCollectionOf(AddressUseData::class)]
        public readonly array $uses,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $offers,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $disabled = [],
    ) {}
}
