<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An automation in the list: its name, what it waits for and what it does then, and at its end how it stands, with the
 * moment of that, or only its next time.
 */
#[TypeScript]
final class AutomationListItemData extends ListPageItemData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  Option<string>  $when
     * @param  Option<string>  $what
     * @param  Icon  $icon
     * @param  string  $href
     * @param  string  $section
     * @param  Option<string>  $at
     * @param  bool  $isPaused
     */
    public function __construct(
        string $key,
        string $label,
        public readonly Option $when,
        public readonly Option $what,
        Icon $icon,
        string $href,
        string $section,
        public readonly Option $at = new None(),
        public readonly bool $isPaused = false,
    ) {
        parent::__construct($key, $label, new None(), $icon, href: new Some($href), section: new Some($section));
    }

    /**
     * The item with the word for how it stands, without a mark on its icon.
     */
    public function withState(string $label): self
    {
        return clone ($this, ['iconStatusLabel' => new Some($label)]);
    }

    /**
     * The item with the moment of how it stands, or its next time when it has no such word.
     *
     * @param  Option<string>  $at
     * @return self
     */
    public function withMoment(Option $at): self
    {
        return clone ($this, ['at' => $at]);
    }

    /**
     * The item of an automation that is off, with the word for that.
     */
    public function asPaused(string $label): self
    {
        return clone ($this, [
            'iconStatusLabel' => new Some($label),
            'isPaused' => true,
        ]);
    }
}
