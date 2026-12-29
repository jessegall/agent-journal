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
use Spatie\LaravelData\Optional;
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
     * @param  Option<Icon>  $icon
     * @param  Option<DialogReferenceData>  $dialog  the dialog it opens in place of being chosen
     * @param  string|Optional  $group  the name the option stands under, with the others of it
     * @param  Option<string>  $dangerSubmit  what the red button of the form says while this is chosen
     */
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly Option $parentValue,
        public readonly Option $note = new None(),
        public readonly bool $isUnavailable = false,
        public readonly Option $icon = new None(),
        public readonly Option $dialog = new None(),
        public readonly string|Optional $group = new Optional(),
        public readonly Option $dangerSubmit = new None(),
    ) {}

    /**
     * An option that shows its own value, offered while the parent field has this choice.
     */
    public static function under(string $parentValue, string $value, string $label): self
    {
        return new self($value, $label, new Some($parentValue));
    }

    /**
     * An option with its value and its label, always offered.
     */
    public static function of(string $value, string $label): self
    {
        return self::from([
            'value' => $value,
            'label' => $label,
        ]);
    }

    /**
     * An option whose label is its value, always offered.
     */
    public static function fromValue(string $value): self
    {
        return self::from([
            'value' => $value,
            'label' => $value,
        ]);
    }

    /**
     * The option under the name, with the others of it.
     */
    public function inGroup(string $name): self
    {
        return clone ($this, ['group' => $name]);
    }

    /**
     * An option that opens the dialog in place of being chosen.
     *
     * @param  string  $value
     * @param  string  $label
     * @param  string  $note
     * @param  DialogReferenceData  $dialog
     * @param  Icon  $icon
     * @return self
     */
    public static function opening(
        string $value,
        string $label,
        string $note,
        DialogReferenceData $dialog,
        Icon $icon,
    ): self {
        return self::from([
            'value' => $value,
            'label' => $label,
            'note' => $note,
            'icon' => $icon,
            'dialog' => $dialog,
        ]);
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
