<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One option of a choice field: the value the form sends, the label it shows, and the choice of another field it belongs to,
 * null when it is always offered. Its note is the line under its label, and its icon stands beside it. An unavailable option
 * shows its note and cannot be chosen; one with an address opens it.
 */
#[TypeScript]
final class CreationOptionData extends JournalData
{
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
     * Whether the other option sends the same value for the same parent choice.
     */
    public function isSameAs(self $option): bool
    {
        return $this->value === $option->value && $this->parentValue === $option->parentValue;
    }
}
