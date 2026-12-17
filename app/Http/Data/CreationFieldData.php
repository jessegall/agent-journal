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
     * @param  string  $name
     * @param  string  $label
     * @param  CreationFieldType  $type
     * @param  list<CreationOptionData>  $options  what a field of one choice or of choices offers
     * @param  list<string>  $chosen  the options a field of choices starts with
     * @param  string  $hint  the line under the field; empty for none
     * @param  list<CreationFieldData>  $columns  the fields each entry of a field of entries has
     * @param  list<array<string, string>>  $entries  the entries a field of entries starts with
     * @param  string  $addLabel  the button that adds an entry
     * @param  string|null  $placeholder  the words an empty field shows; null for a field that is never empty
     * @param  string  $value
     * @param  string|null  $parentName  the field whose choice decides which options are offered; null for none
     */
    public function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly CreationFieldType $type,
        public readonly string|null $placeholder,
        public readonly string $value = '',
        #[DataCollectionOf(CreationOptionData::class)]
        public readonly array $options = [],
        public readonly array $chosen = [],
        public readonly string $hint = '',
        #[DataCollectionOf(CreationFieldData::class)]
        public readonly array $columns = [],
        public readonly array $entries = [],
        public readonly string $addLabel = '',
        public readonly string|null $parentName = null,
    ) {}

    /**
     * A switch that is on or off, sent as 1 or 0; with a parent, it can be on only while its parent switch is.
     */
    public static function toggle(
        string $name,
        string $label,
        bool $isOn,
        string $hint,
        string|null $parentName = null,
    ): self {
        $value = $isOn ? '1' : '0';

        return new self(
            $name,
            $label,
            CreationFieldType::Toggle,
            null,
            $value,
            hint: $hint,
            parentName: $parentName,
        );
    }

    /**
     * A field of one line of text.
     */
    public static function text(string $name, string $label, string|null $placeholder, string $value = ''): self
    {
        return new self($name, $label, CreationFieldType::Text, $placeholder, $value);
    }

    /**
     * A field that takes a folder of the machine, typed or picked from its folders.
     */
    public static function folder(string $name, string $label, string $placeholder, string $value = ''): self
    {
        return new self($name, $label, CreationFieldType::Folder, $placeholder, $value);
    }

    /**
     * A field of Markdown, which offers the placeholders given after {{, each a word and what it stands for.
     *
     * @param  string  $name
     * @param  string  $label
     * @param  string  $placeholder
     * @param  string  $value
     * @param  list<CreationOptionData>  $placeholders
     * @return self
     */
    public static function markdown(string $name, string $label, string $placeholder, string $value = '', array $placeholders = []): self
    {
        return new self(
            $name,
            $label,
            CreationFieldType::Markdown,
            $placeholder,
            $value,
            $placeholders,
        );
    }

    /**
     * A field that takes files from the user's machine, of the types the accepted list names, such as .md.
     */
    public static function files(string $name, string $label, string $accepted, string $hint = ''): self
    {
        return new self($name, $label, CreationFieldType::Files, $accepted, hint: $hint);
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
     * A field in which one option is chosen. With a parent field, it offers the options of what is chosen there.
     *
     * @param  string  $name
     * @param  string  $label
     * @param  list<CreationOptionData>  $options
     * @param  string  $value
     * @param  string|null  $parentName
     * @return self
     */
    public static function choice(
        string $name,
        string $label,
        array $options,
        string $value,
        string|null $parentName = null,
    ): self {
        return new self(
            $name,
            $label,
            CreationFieldType::Choice,
            null,
            $value,
            options: $options,
            parentName: $parentName,
        );
    }

    /**
     * A field in which any number of the options can be chosen; its placeholder says what none chosen means.
     *
     * @param  string  $name
     * @param  string  $label
     * @param  string  $placeholder
     * @param  list<CreationOptionData>  $options
     * @param  list<string>  $chosen
     * @param  string  $hint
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

    /**
     * A field that holds any number of entries, each with the same few fields; its placeholder says what none means.
     *
     * @param  string  $name
     * @param  string  $label
     * @param  string  $placeholder
     * @param  list<CreationFieldData>  $columns
     * @param  list<array<string, string>>  $entries
     * @param  string  $addLabel
     * @param  string  $hint
     * @return self
     */
    public static function entries(
        string $name,
        string $label,
        string $placeholder,
        array $columns,
        array $entries,
        string $addLabel,
        string $hint = '',
    ): self {
        return new self(
            $name,
            $label,
            CreationFieldType::Entries,
            $placeholder,
            hint: $hint,
            columns: $columns,
            entries: $entries,
            addLabel: $addLabel,
        );
    }
}
