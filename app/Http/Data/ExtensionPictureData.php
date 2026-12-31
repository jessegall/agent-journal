<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One screenshot as the page shows it.
 */
#[TypeScript]
final class ExtensionPictureData extends JournalData
{
    /**
     * @param  string  $src
     * @param  int  $width
     * @param  int  $height
     * @param  string  $place  which of how many it is, such as "2 of 4"
     * @param  string  $label  what it is, for one who does not see it
     * @param  Option<string>  $caption
     */
    public function __construct(
        public readonly string $src,
        public readonly int $width,
        public readonly int $height,
        public readonly string $place,
        public readonly string $label,
        public readonly Option $caption,
    ) {}
}
