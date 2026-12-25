<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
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
     */
    public function __construct(
        public readonly PublicAddressData $address,
        #[DataCollectionOf(TunnelServiceData::class)]
        public readonly array $services,
        #[DataCollectionOf(AddressUseData::class)]
        public readonly array $uses,
    ) {}
}
