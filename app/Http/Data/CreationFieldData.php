<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Enums\CreationFieldType;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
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
     * @param  Option<string>  $placeholder  the words an empty field shows; null for a field that is never empty
     * @param  Option<string>  $value  the text the field starts with; none for an empty field
     * @param  Option<string>  $parentName  the field whose choice decides which options are offered; null for none
     * @param  Option<PageComponentData>  $component  what draws a field of a domain; none for any other field
     * @param  int|Optional  $lineCount  how many lines a field of several lines shows, when it is not the usual few
     * @param  bool|Optional  $searchesServer  whether the server searches the options, and only some are given
     * @param  Option<CreationConditionData>  $enabledWhile  none for a field that can always be used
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
        public readonly Option $parentName = new None(),
        public readonly Option $component = new None(),
        public readonly int|Optional $lineCount = new Optional(),
        public readonly bool|Optional $searchesServer = new Optional(),
        public readonly Option $enabledWhile = new None(),
    ) {}

    /**
     * A switch that is on or off, sent as 1 or 0.
     *
     * @param  string  $name
     * @param  string  $label
     * @param  bool  $isOn
     * @param  string  $hint
     * @return self
     */
    public static function toggle(
        string $name,
        string $label,
        bool $isOn,
        string $hint,
    ): self {
        $value = $isOn ? '1' : '0';

        return new self(
            $name,
            $label,
            CreationFieldType::Toggle,
            new None(),
            Option::fromValue($value),
            hint: Option::fromValue($hint),
        );
    }

    /**
     * A radio group of cards, one for each option, its note below its label.
     *
     * @param  string  $name
     * @param  string  $label
     * @param  list<CreationOptionData>  $options
     * @param  string  $value
     * @return self
     */
    public static function cards(string $name, string $label, array $options, string $value): self
    {
        return new self(
            $name,
            $label,
            CreationFieldType::Cards,
            new None(),
            new Some($value),
            options: $options,
        );
    }

    /**
     * A line with a switch at its end that is on or off, sent as 1 or 0.
     */
    public static function switchLine(string $name, string $label, bool $isOn): self
    {
        $value = $isOn ? '1' : '0';

        return new self($name, $label, CreationFieldType::SwitchLine, new None(), new Some($value));
    }

    /**
     * The field that can be used only while the other field has the value.
     */
    public function enabledWhile(string $field, string $value): self
    {
        return clone ($this, ['enabledWhile' => new Some(CreationConditionData::from([
            'field' => $field,
            'value' => $value,
        ]))]);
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
     * The field that shows this many lines.
     */
    public function withLineCount(int $lineCount): self
    {
        return clone ($this, ['lineCount' => $lineCount]);
    }

    /**
     * The field whose options the server searches, as only some of them are given.
     */
    public function searchedOnServer(): self
    {
        return clone ($this, ['searchesServer' => true]);
    }

    /**
     * A field in which one option is chosen. With a parent field, it offers the options of what is chosen there.
     *
     * @param  string  $name
     * @param  string  $label
     * @param  list<CreationOptionData>  $options
     * @param  Option<string>  $value
     * @param  Option<string>  $parentName
     * @param  Option<string>  $hint
     * @return self
     */
    public static function choice(
        string $name,
        string $label,
        array $options,
        Option $value = new None(),
        Option $parentName = new None(),
        Option $hint = new None(),
    ): self {
        return new self(
            $name,
            $label,
            CreationFieldType::Choice,
            new None(),
            $value,
            options: $options,
            hint: $hint,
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
}
