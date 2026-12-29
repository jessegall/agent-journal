<?php

declare(strict_types=1);

namespace Tests\Everything\Inputs;

use App\Mcp\ToolSchema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Server\Tool;

/**
 * Makes the inputs of a tool from its JSON schema, which it reads as the rules of a form.
 */
final readonly class ToolInputs
{
    /**
     * How deep fields within fields are followed.
     */
    private const int MOST_LEVELS = 4;

    public function __construct(private RuleInputs $inputs, private RecordFinder $records) {}

    /**
     * The inputs of the tool, those of each shape a field of it can take included.
     *
     * @param  Tool  $tool
     * @param  array<string, mixed>  $heard  the rules by which it refused so far
     * @return list<CallInput>
     */
    public function of(Tool $tool, array $heard = []): array
    {
        $schema = ToolSchema::of($tool);

        // What it refuses by can name a value of the command, which the tool itself does not take.
        $taken = array_filter(
            $heard,
            static fn (string $field): bool => isset($schema->fields()[Str::before($field, '.')]),
            ARRAY_FILTER_USE_KEY,
        );

        $names = array_keys(array_filter(
            $schema->fields(),
            static fn (ToolSchema $field): bool => $field->types() === ['string'] && $field->values() === [],
        ));
        $known = $names === [] ? [] : $this->records->together($names);
        $rules = [...self::rulesOf($schema), ...$taken];
        $inputs = $this->inputs->of($rules, $this->records->notedFor($tool->name()), $known);
        $inputs = array_map(static fn (CallInput $input): CallInput => self::judged($input, $schema), $inputs);

        foreach ($schema->fields() as $name => $field) {
            foreach (array_slice($field->shapes(), 1) as $shape) {
                $rules = [...self::rulesOf($schema, without: $name), ...self::rulesWithin($name, $shape, 1)];

                foreach ($this->inputs->of($rules) as $input) {
                    if ($input->isValid) {
                        $inputs[] = new CallInput("{$name} as {$shape->label()}: {$input->name}", $input->values);
                    }
                }
            }
        }

        return $inputs;
    }

    /**
     * The input, which the tool may take too when it leaves out a field its schema does not ask for: what the tool
     * makes of it may need more than the tool itself.
     */
    private static function judged(CallInput $input, ToolSchema $schema): CallInput
    {
        $path = explode('.', Str::after($input->name, 'without '));

        if ($input->isValid || ! str_starts_with($input->name, 'without ') || self::requiresAt($schema, $path)) {
            return $input;
        }

        return new CallInput($input->name, $input->values, isValid: false);
    }

    /**
     * Whether the schema asks for the field at the path.
     *
     * @param  ToolSchema  $schema
     * @param  non-empty-list<string>  $path
     * @return bool
     */
    private static function requiresAt(ToolSchema $schema, array $path): bool
    {
        [$name, $inner] = [$path[0], array_slice($path, 1)];
        $field = $schema->fields()[$name] ?? null;

        return $schema->requires($name)
            && ($inner === [] || ($field !== null && self::requiresAt($field->withFields(), $inner)));
    }

    /**
     * The rules of every field of the schema, by its nested name.
     *
     * @param  ToolSchema  $schema
     * @param  string  $without  a field that is left out
     * @return array<string, list<mixed>>
     */
    private static function rulesOf(ToolSchema $schema, string $without = ''): array
    {
        $rules = [];

        foreach ($schema->fields() as $name => $field) {
            if ($name !== $without) {
                $rules = [...$rules, ...self::rulesOfField($name, $field, $schema->requires($name), 1)];
            }
        }

        return $rules;
    }

    /**
     * The rules of one field, with those of what it holds.
     *
     * @param  string  $name
     * @param  ToolSchema  $field
     * @param  bool  $isRequired
     * @param  int  $level
     * @return array<string, list<mixed>>
     */
    private static function rulesOfField(string $name, ToolSchema $field, bool $isRequired, int $level): array
    {
        $need = $isRequired ? 'required' : 'sometimes';
        $shaped = $field->withFields();

        if ($shaped->fields() !== [] && $level < self::MOST_LEVELS) {
            return self::rulesWithin($name, $shaped, $level, $isRequired);
        }

        if ($field->values() !== []) {
            return [$name => [$need, Rule::in($field->values())]];
        }

        if ($field->isList()) {
            foreach ($field->item() as $item) {
                return $level < self::MOST_LEVELS
                    ? self::rulesOfField("{$name}.*", $item, $isRequired, $level + 1)
                    : [$name => [$need, 'array']];
            }

            return [$name => [$need, 'array']];
        }

        $type = match (true) {
            $field->isSwitch() => 'boolean',
            $field->isNumber() => 'integer',
            $field->isObject() => 'array',
            default => 'string',
        };

        $limits = [
            ...$field->limitOf('minimum')->orElse($field->limitOf('minLength'))->map(
                static fn (int $limit): string => "min:{$limit}",
            ),
            ...$field->limitOf('maximum')->orElse($field->limitOf('maxLength'))->map(
                static fn (int $limit): string => "max:{$limit}",
            ),
        ];

        return [$name => [$need, $type, ...$limits]];
    }

    /**
     * The rules of the fields inside a field.
     *
     * @param  string  $name
     * @param  ToolSchema  $shape
     * @param  int  $level
     * @param  bool  $isRequired
     * @return array<string, list<mixed>>
     */
    private static function rulesWithin(string $name, ToolSchema $shape, int $level, bool $isRequired = true): array
    {
        $rules = [];

        foreach ($shape->fields() as $inner => $field) {
            $needed = $isRequired && $shape->requires($inner);
            $rules = [...$rules, ...self::rulesOfField("{$name}.{$inner}", $field, $needed, $level + 1)];
        }

        return $rules;
    }
}
