<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Data;

use App\Engine\Data\JournalData;
use App\Http\TerminalMenus\Contracts\MenuSection;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * A confirmation before something is deleted, framed in Danger: the prompt, what it deletes, and the choice that keeps
 * everything, focused first, beside the one that deletes.
 */
final class MenuConfirmData extends JournalData implements MenuSection
{
    #[Computed]
    public string $type {
        get => 'confirm';
    }

    /**
     * @param  string  $key
     * @param  string  $prompt
     * @param  string  $consequence
     * @param  list<TerminalMenuItemData>  $items  the choice that keeps everything, then the one that deletes
     */
    public function __construct(
        public readonly string $key,
        public readonly string $prompt,
        public readonly string $consequence,
        #[DataCollectionOf(TerminalMenuItemData::class)]
        public readonly array $items,
    ) {}

    /**
     * The prompt with the choice that keeps everything and the one that deletes.
     */
    public static function of(
        string $prompt,
        string $consequence,
        TerminalMenuItemData $keep,
        TerminalMenuItemData $delete,
    ): self {
        return new self('confirm', $prompt, $consequence, [$keep, $delete]);
    }
}
