<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Http\Enums\CreationFieldType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One field of a creation form: what it is called, how it is typed and what it says while empty.
 */
#[TypeScript]
final class CreationFieldData extends JournalData
{
    /**
     * @param  list<CreationOptionData>  $options  what a field of choices offers
     * @param  list<string>  $chosen  the options a field of choices starts with
     * @param  string  $hint  the line under the field; empty for none
     */
    public function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly CreationFieldType $type,
        public readonly string $placeholder,
        public readonly string $value = '',
        #[DataCollectionOf(CreationOptionData::class)]
        public readonly array $options = [],
        public readonly array $chosen = [],
        public readonly string $hint = '',
    ) {}

    /**
     * A field of one line of text.
     */
    public static function text(string $name, string $label, string $placeholder, string $value = ''): self
    {
        return new self($name, $label, CreationFieldType::Text, $placeholder, $value);
    }

    /**
     * A field of several lines of text.
     */
    public static function multiline(
        string $name,
        string $label,
        string $placeholder,
        string $value = '',
        string $hint = '',
    ): self {
        return new self(
            $name,
            $label,
            CreationFieldType::Multiline,
            $placeholder,
            $value,
            hint: $hint,
        );
    }

    /**
     * A field in which any number of the options can be chosen; its placeholder says what none chosen means.
     *
     * @param  list<CreationOptionData>  $options
     * @param  list<string>  $chosen
     * @return self
     */
    public static function choices(
        string $name,
        string $label,
        string $placeholder,
        array $options,
        array $chosen,
        string $hint = '',
    ): self {
        return new self(
            $name,
            $label,
            CreationFieldType::Choices,
            $placeholder,
            options: $options,
            chosen: $chosen,
            hint: $hint,
        );
    }
}
