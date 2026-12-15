<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Sections;

use App\Engine\Data\JournalData;
use App\Http\TerminalMenus\Contracts\MenuSection;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * A question before something is deleted, framed in Danger: the question, what it deletes, and the choice that keeps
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
     * @param  string  $question
     * @param  string  $consequence
     * @param  list<TerminalMenuItemData>  $items  the choice that keeps everything, then the one that deletes
     */
    public function __construct(
        public readonly string $key,
        public readonly string $question,
        public readonly string $consequence,
        #[DataCollectionOf(TerminalMenuItemData::class)]
        public readonly array $items,
    ) {}

    /**
     * The question with the choice that keeps everything and the one that deletes.
     */
    public static function of(
        string $question,
        string $consequence,
        TerminalMenuItemData $keep,
        TerminalMenuItemData $delete,
    ): self {
        return new self('confirm', $question, $consequence, [$keep, $delete]);
    }
}
