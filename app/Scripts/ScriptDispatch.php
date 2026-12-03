<?php

declare(strict_types=1);

namespace App\Scripts;

use App\Bus\Contracts\Command;
use App\Profiles\Enums\DiagnosticCode;
use App\Scripts\Data\DispatchArgument;
use App\Scripts\Data\DispatchOperand;
use App\Scripts\Data\ScriptRange;
use App\Scripts\Dtos\ScriptLine;
use App\Scripts\Exceptions\ScriptSyntaxError;
use BackedEnum;
use JsonException;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionType;
use ReflectionUnionType;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;
use UnitEnum;

final readonly class ScriptDispatch
{
    private const string ARGUMENT = <<<'REGEX'
        ~\G\s*([A-Za-z_]\w*)\s*:\s*
        (?:(?:event|hook)\.([A-Za-z_]\w*(?:\.[A-Za-z_]\w*)*)|(?<literal>(?&json)))
        \s*(?:,\s*(?=.)|$)
        (?(DEFINE)
            (?<string>"(?:[^"\\]|\\.)*")
            (?<json> (?&string) | true | false | null | -?\d+(?:\.\d+)?(?:[eE][+-]?\d+)?
                | \[\s*(?:(?&json)(?:\s*,\s*(?&json))*)?\s*\]
                | \{\s*(?:(?&string)\s*:\s*(?&json)(?:\s*,\s*(?&string)\s*:\s*(?&json))*)?\s*\}
            )
        )~x
        REGEX;

    public function __construct(private ScriptCatalogue $catalogue) {}

    public function parse(ScriptLine $line): DispatchOperand
    {
        if (preg_match('/^([A-Za-z_][\w.]*)\((.*)\)$/D', $line->operand, $parts) !== 1) {
            throw self::invalid($line->operandSource);
        }

        $arguments = [];
        $cursor = 0;
        $body = $parts[2];

        while ($cursor < strlen($body)) {
            if (preg_match(self::ARGUMENT, $body, $match, PREG_UNMATCHED_AS_NULL, $cursor) !== 1) {
                throw self::invalid($line->operandSource);
            }

            $cursor += strlen($match[0]);
            $name = $match[1];

            if (isset($arguments[$name])) {
                throw self::invalid($line->operandSource);
            }

            try {
                $path = $match[2] === null ? [] : explode('.', $match[2]);
                $literal = $match['literal'] === null ? null : json_decode($match['literal'], true, 16, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                throw self::invalid($line->operandSource);
            }

            $arguments[$name] = new DispatchArgument($name, $path, $literal);
        }

        return new DispatchOperand($parts[1], array_values($arguments));
    }

    /** @param class-string $input */
    public function validate(DispatchOperand $call, string $input, ScriptRange $range): void
    {
        $parameters = $this->parameters($call, $range);
        $fields = ScriptCatalogue::fieldTypes($input);
        $supplied = [];

        foreach ($call->arguments as $argument) {
            $parameter = $parameters[$argument->name] ?? throw self::invalid($range);
            $supplied[$argument->name] = true;

            if ($argument->path === []) {
                $this->literal($argument->literal, $parameter->getType(), $range);

                continue;
            }

            $path = implode('.', $argument->path);
            $field = $fields[$path] ?? throw self::invalid($range);

            if (! self::accepts($parameter->getType(), $field->getName(), $field->allowsNull())) {
                throw self::invalid($range);
            }
        }

        foreach ($parameters as $name => $parameter) {
            if (! isset($supplied[$name]) && ! $parameter->isOptional()) {
                throw self::invalid($range);
            }
        }
    }

    /** @return Command<mixed> */
    public function command(DispatchOperand $call, object $input, ScriptRange $range): Command
    {
        $this->validate($call, $input::class, $range);
        $parameters = $this->parameters($call, $range);
        $arguments = [];

        foreach ($call->arguments as $argument) {
            $arguments[$argument->name] = $argument->path === []
                ? $this->literal($argument->literal, $parameters[$argument->name]->getType(), $range)
                : self::field($input, $argument->path);
        }

        $command = $this->catalogue->commands()[$call->command] ?? throw self::invalid($range);

        return new $command(...$arguments);
    }

    /** @return array<string, ReflectionParameter> */
    private function parameters(DispatchOperand $call, ScriptRange $range): array
    {
        $command = $this->catalogue->commands()[$call->command] ?? throw ScriptSyntaxError::at(
            DiagnosticCode::UnknownCommand, $range, "Unknown command {$call->command}.",
        );

        $parameters = new ReflectionClass($command)->getConstructor()?->getParameters() ?? [];

        return array_column($parameters, null, 'name');
    }

    /** @param list<string> $path */
    private static function field(object $input, array $path): mixed
    {
        return array_reduce($path, static fn (mixed $value, string $field): mixed => $value->$field, $input);
    }

    private function literal(mixed $value, ReflectionType|null $type, ScriptRange $range): mixed
    {
        $given = get_debug_type($value);

        if (self::accepts($type, $given, $value === null)) {
            return $value;
        }

        $types = $type instanceof ReflectionUnionType ? $type->getTypes() : [$type];

        foreach ($types as $declared) {
            if (! $declared instanceof ReflectionNamedType || $declared->isBuiltin()) {
                continue;
            }

            $class = $declared->getName();

            if (is_subclass_of($class, BackedEnum::class) && (is_string($value) || is_int($value))) {
                foreach ($class::cases() as $case) {
                    if ($case->value === $value) {
                        return $case;
                    }
                }
            }

            if (is_subclass_of($class, UnitEnum::class) && is_string($value)) {
                foreach ($class::cases() as $case) {
                    if ($case->name === $value) {
                        return $case;
                    }
                }
            }

            if (is_array($value) && (is_subclass_of($class, Data::class) || is_subclass_of($class, Dto::class))) {
                return $class::from($value);
            }
        }

        throw self::invalid($range);
    }

    private static function accepts(ReflectionType|null $type, string $given, bool $nullable): bool
    {
        if ($type === null) {
            return true;
        }

        if ($nullable && ! $type->allowsNull()) {
            return false;
        }

        if ($type instanceof ReflectionUnionType) {
            return array_any($type->getTypes(), fn (ReflectionType $member) => self::accepts($member, $given, false));
        }

        if (! $type instanceof ReflectionNamedType) {
            return false;
        }

        $name = $type->getName();

        return $name === $given || $name === 'mixed' || ($given === 'null' && $type->allowsNull())
            || ($name === 'float' && $given === 'int') || (! $type->isBuiltin() && is_a($given, $name, true));
    }

    private static function invalid(ScriptRange $range): ScriptSyntaxError
    {
        return ScriptSyntaxError::at(DiagnosticCode::InvalidForm, $range, 'Invalid command arguments.');
    }
}
