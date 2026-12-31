<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Play button of a design that can be played here: where a press asks, where the door is and the screens it has,
 * the one it starts at first.
 */
#[TypeScript]
final class PlayData extends JournalData
{
    /**
     * @param  string  $askHref
     * @param  string  $doorAddress
     * @param  list<PlayLinkData>  $screens
     * @param  string  $followHref  where a link to another artifact is asked about
     */
    public function __construct(
        public readonly string $askHref,
        public readonly string $doorAddress,
        public readonly array $screens,
        public readonly string $followHref,
    ) {}
}
