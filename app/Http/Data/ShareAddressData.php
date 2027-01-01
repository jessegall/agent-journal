<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a share dialog says about the public address.
 */
#[TypeScript]
final class ShareAddressData extends JournalData
{
    /**
     * @param  Option<string>  $address  none while there is no public address
     * @param  list<ShareTunnelData>  $tunnels  the services that could give one; empty once there is an address
     * @param  Option<string>  $restriction  who can set one up, for someone who cannot
     * @param  Option<string>  $setUpHref  where one is set up; none for someone who cannot
     */
    public function __construct(
        public readonly Option $address,
        #[DataCollectionOf(ShareTunnelData::class)]
        public readonly array $tunnels,
        public readonly Option $restriction,
        public readonly Option $setUpHref = new None(),
    ) {}
}
