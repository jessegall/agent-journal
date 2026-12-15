<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Sections;

use App\Engine\Data\JournalData;
use App\Http\TerminalMenus\Contracts\MenuSection;
use Spatie\LaravelData\Attributes\Computed;

/**
 * The journal's mark, an open book in the accent colour, centred above a first screen's title.
 */
final class MenuMarkData extends JournalData implements MenuSection
{
    #[Computed]
    public string $type {
        get => 'mark';
    }
}
