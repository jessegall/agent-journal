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
        $fields = $this->fieldsOf($held);

        return new ToolFieldData(
            $name,
            ToolTypeLabel::of($schema),
            $isRequired,
            $schema->isList(),
            $schema->description()->map($this->texts->htmlOf(...)),
            $held->values(),
            $fields,
            $choices,
            $fields === [] && $choices === [] ? self::exampleOf($held, $schema->description()) : new None(),
        );
    }

    /**
     * One of the shapes to choose from, with its fields.
     */
    private function choiceOf(ToolSchema $shape): ToolChoiceData
    {
        return new ToolChoiceData($shape->label(), $this->fieldsOf($shape));
    }

    /**
     * What stands for the value: one it allows, the lowest number it takes, or its own words; none for an object without
     * fields.
     *
     * @param  ToolSchema  $schema
     * @param  Option<string>  $description
     * @return Option<ToolExampleData>
     */
    private static function exampleOf(ToolSchema $schema, Option $description): Option
    {
        $values = $schema->values();

        return match (true) {
            $schema->isObject() => new None(),
            $schema->isNumber() => self::literal($values[0] ?? (string) $schema->lowest()),
            $schema->isSwitch() => self::literal('true'),
            $values !== [] => new Some(new ToolExampleData($values[0], ToolExampleType::Value)),
            default => new Some(new ToolExampleData(self::wordsOf($description), ToolExampleType::Words)),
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
        return new Some(new ToolExampleData($text, ToolExampleType::Literal));
    }

    /**
     * What the field says about itself up to its first full stop or colon; dots for a field that says nothing.
     *
     * @param  Option<string>  $description
     * @return string
     */
    private static function wordsOf(Option $description): string
    {
        return $description
            ->map(static fn (string $text): string => rtrim(Str::before(Str::before($text, '. '), ': '), '.'))
            ->getOrElse('…');
    }
}
