<?php

declare(strict_types=1);

namespace App\Http\Pages\ListPage\Data;

use App\Http\Navigation\Enums\Icon;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One action of a page: it visits an address, or opens a dialog the page holds, named, either to fill in or for an
 * agent to draft into; a primary action may offer options behind a caret, such as writing a record yourself or with an
 * agent.
 */
#[TypeScript]
final class PageActionData extends Data
{
    /**
     * @param  list<PageActionData>  $options
     */
    public function __construct(
        public readonly string $label,
        public readonly Icon|null $icon = null,
        public readonly string|null $href = null,
        public readonly string|null $dialog = null,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $options = [],
        public readonly bool $isDrafted = false,
        public readonly string|null $optionsLabel = null,
    ) {}

    public static function visit(string $label, string $href, Icon|null $icon = null): self
    {
        return new self($label, $icon, href: $href);
    }

    public static function dialog(string $label, string $dialog, Icon|null $icon = null): self
    {
        return new self($label, $icon, dialog: $dialog);
    }

    /**
     * Opens the named dialog after an agent asked a few questions and drafted the record into it.
     */
    public static function draft(string $label, string $dialog): self
    {
        return new self($label, dialog: $dialog, isDrafted: true);
    }

    /**
     * The same action with options behind its caret, the caret read by its label (More ways to make a plan).
     *
     * @param  list<PageActionData>  $options
     */
    public function withOptions(array $options, string $optionsLabel): self
    {
        return clone ($this, ['options' => $options, 'optionsLabel' => $optionsLabel]);
    }
}
