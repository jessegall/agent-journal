<?php

declare(strict_types=1);

namespace App\Http\Data\Reading;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One of the parts a reading screen is divided in, each with contents of its own: a link to its first page.
 */
#[TypeScript]
final class ReadingSectionData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $href,
        public readonly Icon $icon,
        public readonly bool $isCurrent,
    ) {}
}
