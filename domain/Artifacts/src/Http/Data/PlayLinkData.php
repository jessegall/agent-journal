<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A screen a playing design can go to, and the address of its page.
 */
#[TypeScript]
final class PlayLinkData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $href,
    ) {}
}
