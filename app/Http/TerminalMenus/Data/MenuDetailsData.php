<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Data;

use App\Engine\Data\JournalData;
use App\Http\TerminalMenus\Contracts\MenuSection;
use Spatie\LaravelData\Attributes\Computed;

/**
 * The last lines some work printed, shown on its own screen when requested: a title in capitals and each line as its
 * source and its message. The lines are a {state.name} mark the screen's values fill in.
 */
final class MenuDetailsData extends JournalData implements MenuSection
{
    #[Computed]
    public string $type {
        get => 'details';
    }

    public function __construct(
        public readonly string $key,
        public readonly string $title,
        public readonly string $lines,
        public readonly int $height,
    ) {}

    /**
     * The lines under their title, always as many rows as the height.
     */
    public static function of(string $key, string $title, string $lines, int $height): self
    {
        return new self($key, $title, $lines, $height);
    }
}
