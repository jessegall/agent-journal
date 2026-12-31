<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Extensions\Data\ExtensionScreenshotData;

/**
 * The screenshots of an extension that are shown, and why each other file in screenshots/ is left out.
 */
final class ExtensionScreenshots extends JournalDto
{
    /**
     * @param  list<ExtensionScreenshotData>  $shown
     * @param  array<string, string>  $wrong  why each is left out, by its file name
     */
    public function __construct(
        public readonly array $shown,
        public readonly array $wrong,
    ) {}
}
