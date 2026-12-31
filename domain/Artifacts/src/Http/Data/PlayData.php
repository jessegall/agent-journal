<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Play button of a design that can be played here: where a press asks and where the door is.
 */
#[TypeScript]
final class PlayData extends JournalData
{
    public function __construct(
        public readonly string $askHref,
        public readonly string $doorAddress,
    ) {}
}
