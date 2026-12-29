<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The frame of one screen: its address, its name and its size.
 */
#[TypeScript]
final class ScreenFrameData extends JournalData
{
    /**
     * @param  string  $address
     * @param  string  $title
     * @param  int  $width
     * @param  Option<int>  $height  none for a screen as high as the room it is given
     */
    public function __construct(
        public readonly string $address,
        public readonly string $title,
        public readonly int $width,
        public readonly Option $height = new None(),
    ) {}
}
