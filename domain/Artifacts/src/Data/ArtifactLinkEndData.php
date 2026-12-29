<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What came of ending a link.
 */
#[TypeScript]
final class ArtifactLinkEndData extends JournalData
{
    /**
     * @param  bool  $isEnded  false when the artifact has a newer link, which stays
     * @param  int  $generation
     */
    public function __construct(
        public readonly bool $isEnded,
        public readonly int $generation,
    ) {}
}
