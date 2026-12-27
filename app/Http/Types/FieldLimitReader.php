<?php

declare(strict_types=1);

namespace App\Http\Types;

use App\Engine\Bus\Command;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Reflector;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\DataConfig;
use Spatie\TypeScriptTransformer\References\ClassStringReference;
use Spatie\TypeScriptTransformer\Transformed\Transformed;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptObjectLiteral;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptVariableDeclaration;

/**
 * Reads the most each field of a Data takes, so a form stops typing where the server refuses: as a constant beside its
 * type, such as createBookLimits for CreateBookData, or for one field of a command.
 */
final readonly class FieldLimitReader
{
    private const string LIMITS_SUFFIX = 'Limits';

    public function __construct(private DataConfig $config) {}

    /**
     * The constant of every Data among the types that limits a field.
     *
     * @param  array<Transformed>  $types
     * @return list<Transformed>
     */
    public function constantsOf(array $types): array
    {
        $constants = [];

        foreach ($types as $type) {
            foreach (self::dataClassOf($type) as $class) {
                $limits = $this->limitsOf($class);

                if ($limits !== []) {
                    $constants[] = self::constantOf($class, $limits);
                }
            }
        }

        return $constants;
    }

    /**
     * The most the field takes in the Data of the command; none when it takes any length.
     *
     * @param  class-string<Command>  $command
     * @param  string  $field
     * @return Option<int>
     */
    public function limitIn(string $command, string $field): Option
    {
        return self::dataOf($command)->flatMap(
            fn (string $data): Option => Option::fromArraysValue($this->limitsOf($data), $field),
        );
    }

    /**
     * The Data the command takes.
     *
     * @param  class-string<Command>  $command
     * @return Option<class-string<Data>>
     */
    private static function dataOf(string $command): Option
    {
        foreach (Reflector::of($command)->constructor() as $constructor) {
            foreach ($constructor->parameters() as $parameter) {
                foreach ($parameter->typeAssignableTo(Data::class) as $data) {
                    return new Some($data);
                }
            }
        }

        return new None();
    }

    /**
     * The class of the type when it is a Data.
     *
     * @param  Transformed  $type
     * @return Option<class-string<Data>>
     */
    private static function dataClassOf(Transformed $type): Option
    {
        $reference = $type->getReference();

        if ($reference instanceof ClassStringReference && is_a($reference->classString, Data::class, true)) {
            return new Some($reference->classString);
        }

        return new None();
    }

    /**
     * The limit of each field of the Data that has one, by the name of the field.
     *
     * @param  class-string<Data>  $class
     * @return array<string, int>
     */
    private function limitsOf(string $class): array
    {
        $limits = [];

        foreach ($this->config->getDataClass($class)->properties as $property) {
            foreach (Option::fromValue($property->attributes->first(Max::class)) as $limit) {
                $limits[$property->name] = (int) $limit->parameters()[0];
            }
        }

        return $limits;
    }

    /**
     * The constant with the limits, in the module of the class.
     *
     * @param  class-string<Data>  $class
     * @param  non-empty-array<string, int>  $limits
     * @return Transformed
     */
    private static function constantOf(string $class, array $limits): Transformed
    {
        $subject = Str::of($class)->classBasename()->beforeLast(class_basename(Data::class))->camel();
        $name = $subject.self::LIMITS_SUFFIX;
        $declaration = TypeScriptVariableDeclaration::const($name, new TypeScriptObjectLiteral($limits));

        return new Transformed($declaration, new ClassStringReference($class.self::LIMITS_SUFFIX), []);
    }
}
