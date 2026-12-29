<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the share dialog of an artifact says about the public address.
 */
#[TypeScript]
final class ArtifactShareData extends JournalData
{
    /**
     * @param  Option<string>  $address  none while there is no public address
     * @param  list<ArtifactTunnelData>  $tunnels  the services that could give one; empty once there is an address
     * @param  Option<string>  $restriction  who can set one up, for someone who cannot
     * @param  Option<string>  $setUpHref  where one is set up; none for someone who cannot
     * @param  int  $newest  the number of the newest version; 0 without one
     */
    public function __construct(
        public readonly Option $address,
        #[DataCollectionOf(ArtifactTunnelData::class)]
        public readonly array $tunnels,
        public readonly Option $restriction,
        public readonly Option $setUpHref = new None(),
        public readonly int $newest = 0,
    ) {}

    /**
     * The same for an artifact at this newest version.
     */
    public function ofArtifactAt(int $newest): self
    {
        return clone ($this, ['newest' => $newest]);
    }
}
