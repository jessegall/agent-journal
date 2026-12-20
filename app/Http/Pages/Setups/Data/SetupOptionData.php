<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One way on that a setup step offers as a card: the choice it makes, its icon, its title and the
 * line under it, and the address it goes to, or none for a choice the page acts on itself.
 */
#[TypeScript]
final class SetupOptionData extends JournalData
{
    /**
     * @param  string  $choice
     * @param  Icon  $icon
     * @param  string  $title
     * @param  string  $line
     * @param  Option<string>  $href
     * @param  Option<DialogReferenceData>  $dialog  the dialog it opens in place of an address
     */
    public function __construct(
        public readonly string $choice,
        public readonly Icon $icon,
        public readonly string $title,
        public readonly string $line,
        public readonly Option $href = new None(),
        public readonly Option $dialog = new None(),
    ) {}

    /**
     * A card the page acts on itself, by its choice.
     */
    public static function forChoice(string $choice, Icon $icon, string $title, string $line): self
    {
        return new self($choice, $icon, $title, $line);
    }

    /**
     * A card that goes to an address.
     */
    public static function linkTo(string $href, string $choice, Icon $icon, string $title, string $line): self
    {
        return new self($choice, $icon, $title, $line, new Some($href));
    }

    /**
     * A card that opens the dialog.
     */
    public static function opening(
        DialogReferenceData $dialog,
        string $choice,
        Icon $icon,
        string $title,
        string $line,
    ): self {
        return new self($choice, $icon, $title, $line, dialog: new Some($dialog));
    }
}
