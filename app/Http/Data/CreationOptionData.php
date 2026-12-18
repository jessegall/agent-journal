<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Concerns\ComparesInstances;
use App\Engine\Domains\Contracts\InstanceComparator;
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

    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly string|null $parentValue = null,
        public readonly string|null $note = null,
        public readonly bool $isUnavailable = false,
        public readonly string|null $href = null,
        public readonly Icon|null $icon = null,
    ) {}

    /**
     * An option that shows its own value, offered while the parent field has this choice.
     */
    public static function under(string $parentValue, string $value): self
    {
        return new self($value, $value, $parentValue);
    }

    /**
     * An option that opens the address when it is chosen, with its line and icon.
     */
    public static function linkTo(string $value, string $label, string $note, string $href, Icon $icon): self
    {
        return new self(
            $value,
            $label,
            null,
            $note,
            false,
            $href,
            $icon,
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
            && $this->parentValue === $other->parentValue;
    }
}
