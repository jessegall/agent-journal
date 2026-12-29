<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\NavigationSection;

/**
 * One row an extension adds to the menu.
 */
final class ExtensionMenuRowData extends JournalData
{
    public function __construct(
        public readonly string $route,
        public readonly string $label,
        public readonly NavigationSection $section = NavigationSection::Main,
        public readonly int $position = 0,
    ) {}
}
