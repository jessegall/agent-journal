<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Enums\CreationFieldType;
use Carbon\CarbonImmutable;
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
     * @param  Option<string>  $hint  the line under the field; none for none
     * @param  list<CreationFieldData>  $columns  the fields each entry of a field of entries has
     * @param  list<array<string, string>>  $entries  the entries a field of entries starts with
     * @param  Option<string>  $addLabel  the button that adds an entry
     * @param  Option<string>  $placeholder  the words an empty field shows; null for a field that is never empty
     * @param  Option<string>  $value  the text the field starts with; none for an empty field
     * @param  Option<string>  $parentName  the field whose choice decides which options are offered; null for none
     * @param  Option<PageComponentData>  $component  what draws a field of a domain; none for any other field
     */
    public function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly CreationFieldType $type,
        public readonly Option $placeholder,
        public readonly Option $value = new None(),
        #[DataCollectionOf(CreationOptionData::class)]
        public readonly array $options = [],
        public readonly array $chosen = [],
        public readonly Option $hint = new None(),
        #[DataCollectionOf(CreationFieldData::class)]
        public readonly array $columns = [],
        public readonly array $entries = [],
        public readonly Option $addLabel = new None(),
        public readonly Option $parentName = new None(),
        public readonly Option $component = new None(),
    ) {}

    /**
     * A switch that is on or off, sent as 1 or 0; with a parent, it can be on only while its parent switch is.
     *
     * @param  string  $name
     * @param  string  $label
     * @param  bool  $isOn
     * @param  string  $hint
     * @param  Option<string>  $parentName
     * @return self
     */
    public static function toggle(
        string $name,
        string $label,
        bool $isOn,
        string $hint,
        Option $parentName = new None(),
    ): self {
        $value = $isOn ? '1' : '0';

        return new self(
            $name,
            $label,
            CreationFieldType::Toggle,
            new None(),
            Option::fromValue($value),
            hint: Option::fromValue($hint),
            parentName: $parentName,
        );
    }

    /**
     * A field of one line of text.
     *
     * @param  string  $name
     * @param  string  $label
     * @param  Option<string>|string  $placeholder
     * @param  Option<string>  $value
     * @return self
     */
    public static function text(
        string $name,
        string $label,
        Option|string $placeholder,
        Option $value = new None(),
    ): self {
        $shownPlaceholder = Option::ensure($placeholder);

        return new self($name, $label, CreationFieldType::Text, $shownPlaceholder, $value);
    }

    /**
     * A field for the password of the signed-in user, hidden while it is typed.
     */
    public static function password(string $name, string $label): self
    {
        return new self($name, $label, CreationFieldType::Password, new None());
    }

    /**
     * A field of a date and time, picked and shown in the viewer's own time zone and sent with its offset.
     *
     * @param  string  $name
     * @param  string  $label
     * @param  Option<CarbonImmutable>  $value
     * @return self
     */
    public static function time(string $name, string $label, Option $value = new None()): self
    {
        $shownTime = $value->map(static fn (CarbonImmutable $at): string => $at->toAtomString());

        return new self($name, $label, CreationFieldType::Time, new None(), $shownTime);
    }

    /**
     * A field of one text that a component of a domain draws, such as one that picks a folder.
     *
     * @param  string  $name
     * @param  string  $label
     * @param  PageComponentData  $component
     * @param  string  $placeholder
     * @param  Option<string>  $value
     * @return self
     */
    public static function drawnBy(
        string $name,
        string $label,
        PageComponentData $component,
        string $placeholder,
        Option $value = new None(),
    ): self {
        return new self(
            $name,
            $label,
            CreationFieldType::Component,
            new Some($placeholder),
            $value,
            component: new Some($component),
        );
    }

    /**
     * A field of Markdown, which offers the placeholders given after {{, each a word and what it stands for.
     *
     * @param  string  $name
     * @param  string  $label
     * @param  string  $placeholder
     * @param  Option<string>  $value
     * @param  list<CreationOptionData>  $placeholders
     * @return self
     */
    public static function markdown(
        string $name,
        string $label,
        string $placeholder,
        Option $value = new None(),
        array $placeholders = [],
    ): self {
        return new self(
            $name,
            $label,
            CreationFieldType::Markdown,
            new Some($placeholder),
            $value,
            $placeholders,
        );
    }

    /**
     * A field that takes files from the user's machine, of the types the accepted list names, such as .md.
     *
     * @param  string  $name
     * @param  string  $label
     * @param  string  $accepted
     * @param  Option<string>  $hint
     * @return self
     */
    public static function files(string $name, string $label, string $accepted, Option $hint = new None()): self
    {
        return new self($name, $label, CreationFieldType::Files, new Some($accepted), hint: $hint);
    }

    /**
     * A field of several lines of text.
     *
     * @param  string  $name
     * @param  string  $label
     * @param  string  $placeholder
     * @param  Option<string>  $value
     * @param  Option<string>  $hint
     * @return self
     */
    public static function multiline(
        string $name,
        string $label,
        string $placeholder,
        Option $value = new None(),
        Option $hint = new None(),
    ): self {
        return new self(
            $name,
            $label,
            CreationFieldType::Multiline,
            new Some($placeholder),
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
     * @param  Option<string>  $value
     * @param  Option<string>  $parentName
     * @return self
     */
    public static function choice(
        string $name,
        string $label,
        array $options,
        Option $value = new None(),
        Option $parentName = new None(),
    ): self {
        return new self(
            $name,
            $label,
            CreationFieldType::Choice,
            new None(),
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
     * @param  Option<string>  $hint
     * @return self
     */
    public static function choices(
        string $name,
        string $label,
        string $placeholder,
        array $options,
        array $chosen,
        Option $hint = new None(),
    ): self {
        return new self(
            $name,
            $label,
            CreationFieldType::Choices,
            new Some($placeholder),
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
     * @param  Option<string>  $hint
     * @return self
     */
    public static function entries(
        string $name,
        string $label,
        string $placeholder,
        array $columns,
        array $entries,
        string $addLabel,
        Option $hint = new None(),
    ): self {
        return new self(
            $name,
            $label,
            CreationFieldType::Entries,
            new Some($placeholder),
            hint: $hint,
            columns: $columns,
            entries: $entries,
            addLabel: Option::fromValue($addLabel),
        );
    }
}
