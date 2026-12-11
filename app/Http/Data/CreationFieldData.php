<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Http\Enums\CreationFieldType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One field of a creation form: what it is called, how it is typed and what it says while empty.
 */
#[TypeScript]
final class CreationFieldData extends Data
{
    /**
     * @param  list<CreationOptionData>  $options  the options of a choice field; none for any other field
     */
    public function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly CreationFieldType $type,
        public readonly string $placeholder,
        #[DataCollectionOf(CreationOptionData::class)]
        public readonly array $options = [],
    ) {}

    /**
     * A field of one line of text.
     */
    public static function text(string $name, string $label, string $placeholder): self
    {
        return new self($name, $label, CreationFieldType::Text, $placeholder);
    }

    /**
     * A field that chooses one of the options.
     *
     * @param  list<CreationOptionData>  $options
     */
    public static function choice(string $name, string $label, string $placeholder, array $options): self
    {
        return new self($name, $label, CreationFieldType::Choice, $placeholder, $options);
    }
}
