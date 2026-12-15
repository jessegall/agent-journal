<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Sections;

use App\Engine\Data\JournalData;
use App\Http\TerminalMenus\Contracts\MenuSection;
use Spatie\LaravelData\Attributes\Computed;

/**
 * A button.
 */
final class MenuButtonData extends JournalData implements MenuSection
{
    #[Computed]
    public string $type {
        get => 'button';
    }

    public function __construct(
        public readonly string $key,
        public readonly string $label,
    ) {}
}
