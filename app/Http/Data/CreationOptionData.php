<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Concerns\ComparesInstances;
use App\Engine\Domains\Contracts\InstanceComparator;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One option of a choice field: the value the form sends, its label and icon, the note under the label, the address it
 * opens, and the choice of another field it belongs to, null when it is always offered. An unavailable option cannot be
 * chosen.
 */
#[TypeScript]
final class CreationOptionData extends JournalData implements InstanceComparator
{
    use ComparesInstances;

    /**
     * @param  string  $value
     * @param  string  $label
     * @param  Option<string>  $parentValue
     * @param  Option<string>  $note
     * @param  bool  $isUnavailable
     * @param  Option<string>  $href
     * @param  Option<Icon>  $icon
     */
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly Option $parentValue = new None(),
        public readonly Option $note = new None(),
        public readonly bool $isUnavailable = false,
        public readonly Option $href = new None(),
        public readonly Option $icon = new None(),
    ) {}

    /**
     * An option that shows its own value, offered while the parent field has this choice.
     */
    public static function under(string $parentValue, string $value): self
    {
        return new self($value, $value, new Some($parentValue));
    }

    /**
     * An option that opens the address when it is chosen, with its line and icon.
     */
    public static function linkTo(string $value, string $label, string $note, string $href, Icon $icon): self
    {
        return new self(
            $value,
            $label,
            new None(),
            new Some($note),
            false,
            new Some($href),
            new Some($icon),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function equals(InstanceComparator $other): bool
    {
        return $other instanceof self
            && $this->value === $other->value
            && $this->parentValue->isSameAs($other->parentValue);
    }
}
