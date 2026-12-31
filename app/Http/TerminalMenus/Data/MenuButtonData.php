<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Data;

use App\Engine\Data\JournalData;
use App\Http\TerminalMenus\Actions\MenuAction;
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

    /**
     * What pressing the button does: the action's type and values; empty for a button the script reads itself.
     *
     * @var array{}|MenuSelectionData
     */
    public array|MenuSelectionData $onSelect = [];

    public function __construct(
        public readonly string $key,
        public readonly string $label,
    ) {}

    /**
     * The button with what pressing it does.
     */
    public function onSelect(MenuAction $action): static
    {
        return clone ($this, ['onSelect' => $action->selection()]);
    }

    /**
     * The button with its words.
     */
    public static function of(string $key, string $label): self
    {
        return new self($key, $label);
    }
}
