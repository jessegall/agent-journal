<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Sections;

use App\Engine\Data\JournalData;
use App\Http\TerminalMenus\Contracts\MenuSection;
use App\Http\TerminalMenus\Enums\MenuTextLook;
use Spatie\LaravelData\Attributes\Computed;

/**
 * Lines of plain text, such as what a welcome says.
 */
final class MenuTextData extends JournalData implements MenuSection
{
    #[Computed]
    public string $type {
        get => 'text';
    }

    /**
     * @param  list<string>  $lines
     * @param  MenuTextLook  $look
     */
    public function __construct(public readonly array $lines, public readonly MenuTextLook $look) {}

    /**
     * The lines in the look given, each on a row of its own.
     *
     * @param  list<string>  $lines
     * @param  MenuTextLook  $look
     * @return self
     */
    public static function of(array $lines, MenuTextLook $look): self
    {
        return new self($lines, $look);
    }
}
