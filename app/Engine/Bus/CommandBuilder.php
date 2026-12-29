<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Contracts\CommandInput;
use App\Engine\Bus\Exceptions\CommandValueMissing;
use App\Engine\Bus\Exceptions\CommandValueUnfit;
use App\Engine\Options\Option;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use BackedEnum;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

/**
 * Builds a command from what a caller sent: a Data is filled by its class, every other constructor value is taken by its
 * name.
 */
final readonly class CommandBuilder
{
    private const string ID = 'Id';

    private const string IDS = 'Ids';

    /**
     * The command with every constructor value; refused when one it needs was not sent or cannot be used.
     *
     * @template TCommand of Command
     *
     * @param  class-string<TCommand>  $command
     * @param  CommandInput  $input
     * @return TCommand
     *
     * @throws CommandValueMissing
     * @throws CommandValueUnfit
     */
    public function build(string $command, CommandInput $input): Command
    {
        $parameters = Reflector::of($command)->constructor()->map(self::parametersOf(...))->getOrElse([]);
        $values = [];

        foreach ($parameters as $parameter) {
            $values[] = self::valueOf($command, $parameter, $input);
        }

        return new $command(...$values);
    }

    /**
     * The value of one constructor parameter: its Data, an Option of what was sent, or what was sent itself.
     */
    private static function valueOf(string $command, ReflectedParameter $parameter, CommandInput $input): mixed
    {
        foreach ($parameter->typeAssignableTo(Data::class) as $class) {
            return $input->dataOf($class);
        }

        $value = $input->valueFor($parameter);
        $isSentScalar = is_string($value) || is_int($value);
        $enumType = $parameter->typeAssignableTo(BackedEnum::class);

        foreach ($enumType->filter(static fn (): bool => $isSentScalar) as $enum) {
            return $enum::tryFrom($value) ?? throw CommandValueUnfit::named($command, $parameter->name());
        }

        if ($parameter->typeAssignableTo(Option::class)->isDefined()) {
            // The Option of a command holds one plain value, never a list.
            throw_if(is_array($value), CommandValueUnfit::named($command, $parameter->name()));

            return Option::fromValue($value)->map(
                static fn (mixed $sent): mixed => self::plainValueOf($command, $parameter, $sent),
            );
        }

        $isLeftOut = $value === null && $parameter->hasDefaultValue();

        if ($isLeftOut) {
            return $parameter->defaultValue();
        }

        $sent = $value ?? throw CommandValueMissing::named($command, $parameter->name());

        if (! self::fits($parameter, $sent)) {
            throw CommandValueUnfit::named($command, $parameter->name());
        }

        return $sent;
    }

    /**
     * The value an Option holds: a whole number where one belongs, which a form sends as text.
     */
    private static function plainValueOf(string $command, ReflectedParameter $parameter, mixed $sent): mixed
    {
        if ($parameter->optionType()->getOrElse('') !== 'int') {
            return $sent;
        }

        $number = filter_var($sent, FILTER_VALIDATE_INT);

        throw_if($number === false, CommandValueUnfit::named($command, $parameter->name()));

        return $number;
    }

    /**
     * Whether the parameter takes the value, by its declared type.
     */
    private static function fits(ReflectedParameter $parameter, mixed $value): bool
    {
        return $parameter->type()
            ->filter(static fn (DeclaredType $type): bool => ! $type->accepts($value))
            ->isEmpty();
    }

    /**
     * The parameters of a constructor.
     *
     * @param  ReflectedMethod  $constructor
     * @return list<ReflectedParameter>
     */
    private static function parametersOf(ReflectedMethod $constructor): array
    {
        return $constructor->parameters();
    }

    /**
     * The name a page or a tool sends the constructor value under: record for recordId, records for recordIds, and the same name for any
     * other.
     */
    public static function argumentOf(string $parameter): string
    {
        if (str_ends_with($parameter, self::IDS)) {
            return Str::plural(Str::chopEnd($parameter, self::IDS));
        }

        return Str::chopEnd($parameter, self::ID);
    }
}
