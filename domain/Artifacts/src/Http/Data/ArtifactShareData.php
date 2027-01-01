<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\ShareTunnelData;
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
     * @param  list<ShareTunnelData>  $tunnels  the services that could give one; empty once there is an address
     * @param  Option<string>  $restriction  who can set one up, for someone who cannot
     * @param  Option<string>  $setUpHref  where one is set up; none for someone who cannot
     * @param  int  $newest  the number of the newest version; 0 without one
     * @param  Option<ArtifactSharingData>  $sharing  where the link stands; none without a version
     * @param  Option<ArtifactShareActionsData>  $actions  what can be done for that version; none without one
     * @param  Option<ReleaseReviewData>  $copy  the copy of that version being made or ready; none while there is none
     * @param  list<string>  $followed  the events after which the dialog reads it again
     * @param  int  $drawn  how many screens of that version are drawn and ready to go out
     * @param  int  $total  how many screens that version has
     * @param  Option<string>  $goesOut  how much a link to that version sends out; none without one
     * @param  list<string>  $screenNames  the captions of the screens a link sends out
     * @param  list<string>  $fileNames  the files of that version
     * @param  bool  $canPlay  whether that version has code a visitor could play
     * @param  Option<ShareInProgressData>  $inProgress  none unless screens of that version are worked on
     */
    public function __construct(
        public readonly Option $address,
        #[DataCollectionOf(ShareTunnelData::class)]
        public readonly array $tunnels,
        public readonly Option $restriction,
        public readonly Option $setUpHref = new None(),
        public readonly int $newest = 0,
        #[WithCastAndTransformer(OptionCast::class, ArtifactSharingData::class)]
        public readonly Option $sharing = new None(),
        #[WithCastAndTransformer(OptionCast::class, ArtifactShareActionsData::class)]
        public readonly Option $actions = new None(),
        #[WithCastAndTransformer(OptionCast::class, ReleaseReviewData::class)]
        public readonly Option $copy = new None(),
        public readonly array $followed = [],
        public readonly int $drawn = 0,
        public readonly int $total = 0,
        public readonly Option $goesOut = new None(),
        public readonly array $screenNames = [],
        public readonly array $fileNames = [],
        public readonly bool $canPlay = false,
        #[WithCastAndTransformer(OptionCast::class, ShareInProgressData::class)]
        public readonly Option $inProgress = new None(),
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
     * @param  ArtifactSharingData  $sharing
     * @param  ArtifactShareActionsData  $actions
     * @param  Option<ReleaseReviewData>  $copy
     * @param  list<string>  $followed
     * @return self
     */
    public function withSharing(
        ArtifactSharingData $sharing,
        ArtifactShareActionsData $actions,
        Option $copy,
        array $followed,
    ): self {
        return clone ($this, [
            'sharing' => new Some($sharing),
            'actions' => new Some($actions),
            'copy' => $copy,
            'followed' => $followed,
        ]);
    }

    /**
     * The same while screens of the version are worked on.
     */
    public function withInProgress(ShareInProgressData $inProgress): self
    {
        return clone ($this, ['inProgress' => new Some($inProgress)]);
    }

    /**
     * The same with how far the screens of the version are and what goes out of it.
     *
     * @param  int  $drawn
     * @param  list<string>  $screenNames
     * @param  list<string>  $fileNames
     * @param  string  $goesOut
     * @param  bool  $canPlay
     * @return self
     */
    public function withScreens(
        int $drawn,
        array $screenNames,
        array $fileNames,
        string $goesOut,
        bool $canPlay,
    ): self {
        return clone ($this, [
            'canPlay' => $canPlay,
            'drawn' => $drawn,
            'total' => count($screenNames),
            'screenNames' => $screenNames,
            'fileNames' => $fileNames,
            'goesOut' => new Some($goesOut),
        ]);
    }
}
