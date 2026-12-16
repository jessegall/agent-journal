<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Contracts\CommandInput;
use App\Engine\Bus\Contracts\InternalCommand;
use App\Engine\Bus\Exceptions\CommandValueMissing;
use App\Engine\Bus\Exceptions\InternalCommandRefused;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use BackedEnum;
use Illuminate\Support\Str;
use PhpOption\Option;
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
     * The command with every constructor value; refused when one it needs was not sent, or when only the journal itself
     * may build it.
     *
     * @param  class-string<Command>  $command
     * @param  CommandInput  $input
     * @return Command
     *
     * @throws CommandValueMissing
     * @throws InternalCommandRefused
     */
    public function build(string $command, CommandInput $input): Command
    {
        if (is_a($command, InternalCommand::class, true)) {
            throw InternalCommandRefused::forCommand($command);
        }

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

        foreach ($parameter->typeAssignableTo(BackedEnum::class)->filter(static fn (): bool => $isSentScalar) as $enum) {
            return $enum::from($value);
        }

        if ($parameter->typeAssignableTo(Option::class)->isDefined()) {
            return Option::fromValue($value)->filterNot(static fn (mixed $sent): bool => $sent === '');
        }

        $isLeftOut = $value === null && $parameter->hasDefaultValue();

        if ($isLeftOut) {
            return $parameter->defaultValue();
        }

        return $value ?? throw CommandValueMissing::named($command, $parameter->name());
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
