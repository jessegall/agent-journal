<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * One screenshot of an extension that passed the checks.
 */
final class ExtensionScreenshotData extends JournalData
{
    /**
     * @param  string  $name  its file name in screenshots/
     * @param  string  $type  the image type its first bytes say it is
     * @param  int  $width
     * @param  int  $height
     * @param  Option<string>  $caption
     */
    public function __construct(
        public readonly string $name,
        public readonly string $type,
        public readonly int $width,
        public readonly int $height,
        public readonly Option $caption = new None(),
    ) {}
}
