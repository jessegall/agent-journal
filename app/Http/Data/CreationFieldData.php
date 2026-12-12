<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Http\Enums\CreationFieldType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One field of a creation form: what it is called, how it is typed and what it says while empty.
 */
#[TypeScript]
final class CreationFieldData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly CreationFieldType $type,
        public readonly string $placeholder,
        public readonly string $value = '',
    ) {}

    /**
     * A field of one line of text.
     */
    public static function text(string $name, string $label, string $placeholder): self
    {
        return new self($name, $label, CreationFieldType::Text, $placeholder);
    }
}
