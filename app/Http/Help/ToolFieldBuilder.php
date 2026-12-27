<?php

declare(strict_types=1);

namespace App\Http\Help;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\Help\ToolAnswerData;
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
     * The fields a tool takes: those a call needs and the one that says which shape it is, then the others.
     *
     * @param  ToolSchema  $schema
     * @return list<ToolFieldData>
     */
    public function fieldsOf(ToolSchema $schema): array
    {
        return $this->fieldsIn($schema, ToolFieldUse::Call);
    }

    /**
     * What a tool gives back, its fields in the order of the answer.
     */
    public function answerOf(ToolSchema $schema): ToolAnswerData
    {
        $shown = $schema->withFields();
        $held = $shown->item()->getOrElse($shown);

        return ToolAnswerData::from([
            'typeLabel' => ToolTypeLabel::of($shown),
            'isList' => $shown->isList(),
            'fields' => $this->fieldsIn($held, ToolFieldUse::Answer),
            'example' => self::exampleOf($held, $shown),
        ]);
    }

    /**
     * The fields inside the schema, in the order of their use.
     *
     * @param  ToolSchema  $schema
     * @param  ToolFieldUse  $use
     * @return list<ToolFieldData>
     */
    private function fieldsIn(ToolSchema $schema, ToolFieldUse $use): array
    {
        $fields = [];

        foreach ($schema->fields() as $name => $field) {
            $fields[] = $this->fieldOf($name, $field, $schema->requires($name), $use);
        }

        return $use->inOrder($fields);
    }

    /**
     * The field with what it holds, and what is inside it.
     */
    private function fieldOf(string $name, ToolSchema $schema, bool $isRequired, ToolFieldUse $use): ToolFieldData
    {
        $held = $schema->item()->getOrElse($schema);
        $choices = array_map($this->choiceOf(?, $use), $held->shapes());
        $description = $schema->description()->map($this->texts->htmlOf(...));

        return ToolFieldData::from([
            'name' => $name,
            'typeLabel' => ToolTypeLabel::of($schema),
            'isRequired' => $isRequired,
            'mark' => $use->markOf($isRequired),
            'isList' => $schema->isList(),
            'description' => $description,
            'values' => $held->values(),
            'fields' => $this->fieldsIn($held, $use),
            'choices' => $choices,
            'example' => self::exampleOf($held, $schema),
        ]);
    }

    /**
     * One of the shapes to choose from, with its fields.
     */
    private function choiceOf(ToolSchema $shape, ToolFieldUse $use): ToolChoiceData
    {
        return ToolChoiceData::from([
            'label' => $shape->label(),
            'fields' => $this->fieldsIn($shape, $use),
        ]);
    }

    /**
     * What stands for the value the field holds: one it allows, the lowest number it takes, its own example
     * or the words of the field; none for an object, whose fields each have their own.
     *
     * @param  ToolSchema  $held
     * @param  ToolSchema  $field
     * @return Option<ToolExampleData>
     */
    private static function exampleOf(ToolSchema $held, ToolSchema $field): Option
    {
        $values = [...$held->values(), ...$held->example()];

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
