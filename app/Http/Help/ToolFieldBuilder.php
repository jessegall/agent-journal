<?php

declare(strict_types=1);

namespace App\Http\Help;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\Help\ToolChoiceData;
use App\Http\Data\Help\ToolExampleData;
use App\Http\Data\Help\ToolFieldData;
use App\Http\Enums\ToolExampleType;
use App\Mcp\ToolSchema;
use Illuminate\Support\Str;

/**
 * Makes the fields of a tool ready to read out of its schema, each with what stands for it in an example call.
 */
final readonly class ToolFieldBuilder
{
    public function __construct(private ToolTextLinker $texts) {}

    /**
     * The fields inside the schema: those a call needs and the one that says which shape it is, then the others.
     *
     * @param  ToolSchema  $schema
     * @return list<ToolFieldData>
     */
    public function fieldsOf(ToolSchema $schema): array
    {
        $first = [];
        $others = [];

        foreach ($schema->fields() as $name => $field) {
            $isRequired = $schema->requires($name);
            $made = $this->fieldOf($name, $field, $isRequired);

            if ($isRequired || count($field->values()) === 1) {
                $first[] = $made;
            } else {
                $others[] = $made;
            }
        }

        return [...$first, ...$others];
    }

    /**
     * The field with what it holds, and what is inside it.
     */
    private function fieldOf(string $name, ToolSchema $schema, bool $isRequired): ToolFieldData
    {
        $held = $schema->item()->getOrElse($schema);
        $choices = array_map($this->choiceOf(...), $held->shapes());
        $description = $schema->description()->map($this->texts->htmlOf(...));

        return ToolFieldData::from([
            'name' => $name,
            'typeLabel' => ToolTypeLabel::of($schema),
            'isRequired' => $isRequired,
            'isList' => $schema->isList(),
            'description' => $description,
            'values' => $held->values(),
            'fields' => $this->fieldsOf($held),
            'choices' => $choices,
            'example' => self::exampleOf($held, $schema),
        ]);
    }

    /**
     * One of the shapes to choose from, with its fields.
     */
    private function choiceOf(ToolSchema $shape): ToolChoiceData
    {
        return ToolChoiceData::from([
            'label' => $shape->label(),
            'fields' => $this->fieldsOf($shape),
        ]);
    }

    /**
     * What stands for the value the field holds: one it allows, the lowest number it takes, or the words of the field; none
     * for an object, whose fields each have their own.
     *
     * @param  ToolSchema  $held
     * @param  ToolSchema  $field
     * @return Option<ToolExampleData>
     */
    private static function exampleOf(ToolSchema $held, ToolSchema $field): Option
    {
        $values = $held->values();

        return match (true) {
            $held->isObject() => new None(),
            $held->isNumber() => self::literal($values[0] ?? (string) $held->lowest()),
            $held->isSwitch() => self::literal('true'),
            $values !== [] => new Some(ToolExampleData::from([
                'text' => $values[0],
                'type' => ToolExampleType::Value,
            ])),
            default => new Some(ToolExampleData::from([
                'text' => self::wordsOf($field),
                'type' => ToolExampleType::Words,
            ])),
        };
    }

    /**
     * A value that stands in a call without quotes.
     *
     * @param  string  $text
     * @return Option<ToolExampleData>
     */
    private static function literal(string $text): Option
    {
        return new Some(ToolExampleData::from([
            'text' => $text,
            'type' => ToolExampleType::Literal,
        ]));
    }

    /**
     * What the field says about itself up to its first full stop or colon; dots for a field that says nothing.
     */
    private static function wordsOf(ToolSchema $field): string
    {
        return $field->description()
            ->map(static fn (string $text): string => rtrim(Str::before(Str::before($text, '. '), ': '), '.'))
            ->getOrElse('…');
    }
}
