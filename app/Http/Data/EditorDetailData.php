<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Enums\EditorDetailType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One detail beside a text, such as its summary or its status. One that can be changed is saved under its name at the
 * address of the text.
 */
#[TypeScript]
final class EditorDetailData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $label
     * @param  string  $value
     * @param  EditorDetailType  $type
     * @param  array<string, string>  $choices  the label of each choice by its value
     * @param  Option<string>  $placeholder
     * @param  Option<string>  $saveHref  where it is saved; none for the address of the text
     * @param  Option<ReaderPillData>  $pill  the button with its actions
     */
    public function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly string $value,
        public readonly EditorDetailType $type,
        public readonly array $choices,
        public readonly Option $placeholder,
        public readonly Option $saveHref,
        public readonly Option $pill,
    ) {}

    /**
     * The words above the details that follow.
     */
    public static function heading(string $name, string $label): self
    {
        return self::from([
            'name' => $name,
            'label' => $label,
            'value' => $label,
            'type' => EditorDetailType::Heading,
        ]);
    }

    /**
     * A detail that is only read.
     */
    public static function fact(string $name, string $label, string $value): self
    {
        return self::from([
            'name' => $name,
            'label' => $label,
            'value' => $value,
            'type' => EditorDetailType::Fact,
        ]);
    }

    /**
     * Something with actions of its own, such as the chat of the text.
     */
    public static function fromReaderPillData(ReaderPillData $pill): self
    {
        return self::from([
            'name' => $pill->title,
            'label' => $pill->title,
            'value' => $pill->value->getOrElse($pill->title),
            'type' => EditorDetailType::Pill,
            'pill' => $pill,
        ]);
    }

    /**
     * A line or a few that are written.
     */
    public static function text(string $name, string $label, string $value, string $placeholder): self
    {
        return self::from([
            'name' => $name,
            'label' => $label,
            'value' => $value,
            'type' => EditorDetailType::Text,
            'placeholder' => $placeholder,
        ]);
    }

    /**
     * One choice out of a few.
     *
     * @param  string  $name
     * @param  string  $label
     * @param  string  $value
     * @param  array<array-key, string>  $choices
     * @return self
     */
    public static function choice(string $name, string $label, string $value, array $choices): self
    {
        return self::from([
            'name' => $name,
            'label' => $label,
            'value' => $value,
            'type' => EditorDetailType::Choice,
            'choices' => $choices,
        ]);
    }

    /**
     * Something that is on or off.
     */
    public static function switch(string $name, string $label, bool $isOn): self
    {
        return self::from([
            'name' => $name,
            'label' => $label,
            'value' => $isOn ? '1' : '0',
            'type' => EditorDetailType::Switch,
        ]);
    }

    /**
     * The same detail, saved at an address of its own.
     */
    public function savedAt(string $href): self
    {
        return self::from([
            ...$this->all(),
            'saveHref' => $href,
        ]);
    }
}
