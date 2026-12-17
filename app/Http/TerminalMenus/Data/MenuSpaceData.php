<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Data;

use App\Engine\Data\JournalData;
use App\Http\TerminalMenus\Contracts\MenuSection;
use Spatie\LaravelData\Attributes\Computed;

/**
 * One more empty row between the sections around it, beside the one that always stands between two sections.
 */
final class MenuSpaceData extends JournalData implements MenuSection
{
    #[Computed]
    public string $type {
        get => 'space';
    }
}
