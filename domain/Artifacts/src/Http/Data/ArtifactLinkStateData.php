<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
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
     * @param  string  $endsAt
     * @param  string  $sharedBy  the name of who made it
     * @param  bool  $isTemporary  whether a tunnel gives the address, which may change
     * @param  bool  $isPaused  whether nobody can open it now, as its address is not running
     */
    public function __construct(
        public readonly int $version,
        public readonly string $origin,
        public readonly string $endsAt,
        public readonly string $sharedBy,
        public readonly bool $isTemporary,
        public readonly bool $isPaused,
    ) {}
}
