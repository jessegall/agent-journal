<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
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
     * @param  Option<ArtifactReviewData>  $review  where sharing of that version stands; none without one
     * @param  list<string>  $followed  the events after which the dialog reads it again
     */
    public function __construct(
        public readonly Option $address,
        #[DataCollectionOf(ArtifactTunnelData::class)]
        public readonly array $tunnels,
        public readonly Option $restriction,
        public readonly Option $setUpHref = new None(),
        public readonly int $newest = 0,
        #[WithCastAndTransformer(OptionCast::class, ArtifactReviewData::class)]
        public readonly Option $review = new None(),
        public readonly array $followed = [],
    ) {}

    /**
     * The same for an artifact at this newest version.
     */
    public function ofArtifactAt(int $newest): self
    {
        return clone ($this, ['newest' => $newest]);
    }

    /**
     * The same with where sharing stands, and the events that change it.
     *
     * @param  ArtifactReviewData  $review
     * @param  list<string>  $followed
     * @return self
     */
    public function withSharing(ArtifactReviewData $review, array $followed): self
    {
        return clone ($this, [
            'review' => new Some($review),
            'followed' => $followed,
        ]);
    }
}
