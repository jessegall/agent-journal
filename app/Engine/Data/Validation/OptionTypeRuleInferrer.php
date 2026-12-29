<?php

declare(strict_types=1);

namespace App\Engine\Data\Validation;

use App\Casts\OptionCast;
use App\Engine\Options\Option;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\ReflectedMethod;
use Illuminate\Support\Str;
use Override;
use Spatie\LaravelData\Attributes\Validation\BooleanType;
use Spatie\LaravelData\Attributes\Validation\Enum;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Numeric;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Attributes\Validation\ValidationAttribute;
use Spatie\LaravelData\RuleInferrers\RuleInferrer;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Validation\PropertyRules;
use Spatie\LaravelData\Support\Validation\ValidationContext;

/**
 * Checks what a field that holds an Option is sent: a value of the type its doc comment names, or a case of its enum.
 */
final class OptionTypeRuleInferrer implements RuleInferrer
{
    /**
     * The plain type each field of a class holds, by the class and the name of the field; blank for any other type.
     *
     * @var array<class-string, array<string, string>>
     */
    private array $plainTypes = [];

    public function __construct(private readonly ReflectorFactory $reflectors) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function handle(DataProperty $property, PropertyRules $rules, ValidationContext $context): PropertyRules
    {
        if (! $property->type->type->acceptsType(Option::class)) {
            return $rules;
        }

        foreach ($this->rulesFor($property) as $rule) {
            $rules->add($rule);
        }

        return $rules;
    }

    /**
     * The rule of the type the Option holds; none for a type that is checked in another way, such as a Data.
     *
     * @param  DataProperty  $property
     * @return list<ValidationAttribute>
     */
    private function rulesFor(DataProperty $property): array
    {
        if ($property->cast instanceof OptionCast) {
            return $property->cast->enumClass()
                ->map(static fn (string $enum): array => [new Enum($enum, new ShortEnumRule($enum))])
                ->getOrElse([]);
        }

        return match ($this->plainTypeOf($property)) {
            'string' => [new StringType()],
            'int' => [new IntegerType()],
            'float' => [new Numeric()],
            'bool' => [new BooleanType()],
            default => [],
        };
    }

    /**
     * The plain type the field holds, as the doc comment of the constructor names it.
     */
    private function plainTypeOf(DataProperty $property): string
    {
        $types = $this->plainTypes[$property->className] ??= $this->readTypesOf($property->className);

        return $types[$property->name] ?? '';
    }

    /**
     * The plain type of each Option the constructor of the class takes, by the name of its parameter.
     *
     * @param  class-string  $class
     * @return array<string, string>
     */
    private function readTypesOf(string $class): array
    {
        $comment = $this->reflectors->make($class)
            ->constructor()
            ->flatMap(static fn (ReflectedMethod $constructor): Option => $constructor->documentationComment())
            ->getOrElse('');

        $types = [];

        foreach (Str::of($comment)->explode("\n") as $line) {
            foreach (['string', 'int', 'float', 'bool'] as $type) {
                if (Str::contains($line, "@param  Option<{$type}>  \$")) {
                    $name = Str::of($line)->after('$')->before(' ')->trim()->toString();

                    $types[$name] = $type;
                }
            }
        }

        return $types;
    }
}
