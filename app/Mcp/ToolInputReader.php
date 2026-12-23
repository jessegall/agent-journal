<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Options\Option;
use Closure;

/**
 * Reads what each input of a tool takes out of the tool's schema, as short texts by the path of the input.
 */
final readonly class ToolInputReader
{
    /**
     * The keywords of a schema that are no limit: the text has its own words for them or leaves them out.
     */
    private const array KEYWORDS_WITHOUT_LIMIT = ['type', 'enum', 'description', 'additionalProperties'];

    /**
     * The inputs of the schema with those under them, such as days, days[] and trigger[check].command.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, string>
     */
    public function inputsOf(array $schema): array
    {
        return $this->fieldsOf($schema, static fn (string $name): string => $name);
    }

    /**
     * The fields of an object, each with the inputs under it.
     *
     * @param  array<string, mixed>  $schema
     * @param  Closure(string): string  $pathOf  gives the path of a field by its name
     * @return array<string, string>
     */
    private function fieldsOf(array $schema, Closure $pathOf): array
    {
        $requiredNames = self::listIn($schema, 'required');
        $inputs = [];

        foreach (self::listIn($schema, 'properties') as $name => $input) {
            $path = $pathOf($name);
            $isRequired = in_array($name, $requiredNames, true);

            $inputs = [
                ...$inputs,
                $path => self::textOf($input, $isRequired),
                ...$this->inputsUnder($path, $input),
            ];
        }

        return $inputs;
    }

    /**
     * The inputs inside the input: its own fields, what its list holds, and those of each choice it gives.
     *
     * @param  string  $path
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    private function inputsUnder(string $path, array $input): array
    {
        $inputs = $this->fieldsOf($input, static fn (string $name): string => "{$path}.{$name}");

        foreach (Option::fromArraysValue($input, 'items') as $item) {
            $inputs = [...$inputs, ...$this->inputsAt("{$path}[]", $item)];
        }

        $choices = [...self::listIn($input, 'anyOf'), ...self::listIn($input, 'oneOf')];

        foreach ($choices as $position => $choice) {
            $name = self::nameOfChoice($choice, $position);

            $inputs = [...$inputs, ...$this->inputsAt("{$path}[{$name}]", $choice)];
        }

        return $inputs;
    }

    /**
     * The inputs inside what a list holds or a choice gives; the item or the choice itself when it has no fields.
     *
     * @param  string  $path
     * @param  array<string, mixed>  $schema
     * @return array<string, string>
     */
    private function inputsAt(string $path, array $schema): array
    {
        $inputs = $this->inputsUnder($path, $schema);

        if (self::listIn($schema, 'properties') !== []) {
            return $inputs;
        }

        return [
            $path => self::textOf($schema),
            ...$inputs,
        ];
    }

    /**
     * The name of a choice: the one value a field of it allows, or its place in the list.
     *
     * @param  array<string, mixed>  $choice
     * @param  int  $position
     * @return string
     */
    private static function nameOfChoice(array $choice, int $position): string
    {
        foreach (self::listIn($choice, 'properties') as $field) {
            $values = self::listIn($field, 'enum');

            if (count($values) === 1) {
                return (string) $values[0];
            }
        }

        return (string) ($position + 1);
    }

    /**
     * What the input takes: its type, its choices, its limits and what it is for.
     *
     * @param  array<string, mixed>  $input
     * @param  bool  $isRequired
     * @return string
     */
    private static function textOf(array $input, bool $isRequired = false): string
    {
        $demands = self::listIn($input, 'type');

        foreach (Option::fromArraysValue($input, 'enum') as $values) {
            $demands[] = __('core.mcp.tool_changes.input_choices', ['choices' => implode(', ', $values)]);
        }

        if ($isRequired) {
            $demands[] = __('core.mcp.tool_changes.input_required');
        }

        $text = implode(', ', [...$demands, ...self::limitsOf($input)]);

        return Option::fromArraysValue($input, 'description')
            ->map(static fn (string $purpose): string => "{$text}: {$purpose}")
            ->getOrElse($text);
    }

    /**
     * The limits of the input, such as maxLength 80.
     *
     * @param  array<string, mixed>  $input
     * @return list<string>
     */
    private static function limitsOf(array $input): array
    {
        $keywords = array_diff_key($input, array_flip(self::KEYWORDS_WITHOUT_LIMIT));
        $limits = [];

        foreach (array_filter($keywords, is_scalar(...)) as $keyword => $limit) {
            $limits[] = $keyword.' '.json_encode($limit, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        }

        return $limits;
    }

    /**
     * What the schema holds under the keyword, one value as a list of one; empty when it leaves the keyword out.
     *
     * @param  array<string, mixed>  $schema
     * @param  string  $keyword
     * @return array<array-key, mixed>
     */
    private static function listIn(array $schema, string $keyword): array
    {
        return Option::fromArraysValue($schema, $keyword)
            ->map(static fn (mixed $value): array => (array) $value)
            ->getOrElse([]);
    }
}
