<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The link an artifact has, without anything that opens it.
 */
#[TypeScript]
final class ArtifactLinkStateData extends JournalData
{
    /**
     * @param  int  $version  the version the link shows
     * @param  string  $origin  the public address it opens at
     * @param  Option<string>  $endsAt  none while the link never ends
     * @param  string  $sharedBy  the name of who made it
     * @param  bool  $isTemporary  whether a tunnel gives the address, which may change
     * @param  bool  $canBeShown  whether its secret is kept, so the whole link can be shown again
     * @param  bool  $asksPassword  whether it opens only with its password
     * @param  bool  $isPaused  whether nobody can open it now, as its address is not running
     * @param  bool  $takesComments  whether visitors can comment on it
     * @param  bool  $plays  whether visitors can play its copy
     * @param  bool  $canPlay  whether its copy has a playing file
     * @param  bool  $isPreviewed  whether the person who looks saw it play
     * @param  string  $releaseId  the copy it shows
     */
    public function __construct(
        public readonly int $version,
        public readonly string $origin,
        public readonly Option $endsAt,
        public readonly string $sharedBy,
        public readonly bool $isTemporary,
        public readonly bool $isPaused,
        public readonly bool $asksPassword,
        public readonly bool $canBeShown,
        public readonly bool $takesComments,
        public readonly bool $plays,
        public readonly bool $canPlay,
        public readonly bool $isPreviewed,
        public readonly string $releaseId,
    ) {}
}
