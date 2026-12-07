<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use App\Bus\Contracts\Command;
use App\Domains\ScriptCatalogue;
use App\Support\Reflection\Contracts\ReflectorFactory;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedParameter;
use App\Support\Reflection\Reflector;
use BackedEnum;
use Domain\Scripts\Data\DispatchArgument;
use Domain\Scripts\Data\DispatchOperand;
use Domain\Scripts\Data\ScriptRange;
use Domain\Scripts\Dtos\ScriptLine;
use Domain\Scripts\Dtos\ScriptLiteral;
use Domain\Scripts\Enums\DiagnosticCode;
use Domain\Scripts\Exceptions\ScriptSyntaxError;
use PhpOption\Option;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Exceptions\CannotCreateData;
use Throwable;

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

    public function __construct(private ScriptCatalogue $catalogue, private ReflectorFactory $reflectors) {}

    public function parse(ScriptLine $line): DispatchOperand
    {
        $hasInvocation = preg_match('/^([A-Za-z_][\w.]*)\((.*)\)$/D', $line->operand, $pieces) === 1;

        if (! $hasInvocation) {
            throw self::invalid($line->operandSource);
        }

        $arguments = $this->parsedArguments($pieces[2], $line->operandSource);

        return new DispatchOperand($pieces[1], $arguments);
    }

    private static function decodeLiteral(string $json, ScriptRange $range): mixed
    {
        try {
            return ScriptLiteral::from('{"value":'.$json.'}')->value;
        } catch (CannotCreateData $unreadable) {
            throw self::invalid($range, $unreadable);
        }
    }

    /**
     * @param  class-string  $input
     */
    public function validate(DispatchOperand $call, string $input, ScriptRange $range): void
    {
        $parameters = $this->parameters($call, $range);
        $fields = $this->catalogue->fieldTypes($input);
        $supplied = $this->assertArguments($call, $parameters, $fields, $range);

        foreach ($parameters as $name => $parameter) {
            if ($this->hasMissingRequiredArgument($supplied, $name, $parameter)) {
                throw self::invalid($range);
            }
        }
    }

    /**
     * @return Command<mixed>
     */
    public function command(DispatchOperand $call, object $input, ScriptRange $range): Command
    {
        $this->validate($call, $input::class, $range);
        $arguments = $this->commandArguments($call, $input, $range);

        $command = $this->catalogue->commands()[$call->command] ?? throw self::invalid($range);

        return new $command(...$arguments);
    }

    /**
     * @return array<string, ReflectedParameter>
     */
    private function parameters(DispatchOperand $call, ScriptRange $range): array
    {
        $command = $this->catalogue->commands()[$call->command] ?? throw ScriptSyntaxError::at(
            DiagnosticCode::UnknownCommand,
            $range,
            "Unknown command {$call->command}.",
        );

        $class = $this->reflectors->make($command);
        $constructor = $class->constructor();
        $parameters = [];

        foreach ($constructor as $method) {
            foreach ($method->parameters() as $parameter) {
                $parameters[$parameter->name()] = $parameter;
            }
        }

        return $parameters;
    }

    /**
     * @param  Option<DeclaredType>  $declared
     */
    private function literal(mixed $value, Option $declared, ScriptRange $range): mixed
    {
        if ($declared->isEmpty()) {
            return $value;
        }

        $type = $declared->get();

        if ($this->acceptsArgument($type, $value)) {
            return $value;
        }

        foreach ($type->classNames() as $class) {
            $candidate = $this->reflectors->find($class);

            if ($candidate->isEmpty()) {
                continue;
            }

            $declaration = $candidate->get();

            if ($this->canReadEnumValue($declaration, $value)) {
                foreach ($declaration->cases() as $case) {
                    $member = $case->value();

                    if ($this->matchesEnumCase($case, $value, $member)) {
                        return $member;
                    }
                }
            }

            if ($this->hasValueFields($value, $declaration)) {
                return $class::from($value);
            }
        }

        throw self::invalid($range);
    }

    /**
     * @param  Reflector<object>  $declaration
     */
    private static function isValueClass(Reflector $declaration): bool
    {
        return $declaration->isSubclassOf(Data::class) || $declaration->isSubclassOf(Dto::class);
    }

    /**
     * Whether a field of the given type may fill a parameter of the declared type; an untyped parameter takes any.
     *
     * @param  Option<DeclaredType>  $declared
     */
    private function isInputAccepted(Option $declared, string $given, bool $allowsNull): bool
    {
        return $declared->isEmpty() || $this->isInputTypeAccepted($declared->get(), $given, $allowsNull);
    }

    private function isInputTypeAccepted(DeclaredType $type, string $given, bool $allowsNull): bool
    {
        if ($this->hasUnexpectedNull($allowsNull, $type)) {
            return false;
        }

        if (! $type->isNamed()) {
            return array_any($type->members, fn (DeclaredType $member) => $this->isInputTypeAccepted($member, $given, false));
        }

        $name = $type->name();

        return $name === $given || $name === 'mixed' || ($given === 'null' && $type->allowsNull)
            || ($name === 'float' && $given === 'int')
            || (! $type->isBuiltin() && $this->reflectors->is($given, $type->className()));
    }

    private static function invalid(ScriptRange $range, Throwable|null $cause = null): ScriptSyntaxError
    {
        return ScriptSyntaxError::at(DiagnosticCode::InvalidForm, $range, 'Invalid command arguments.', cause: $cause);
    }

    /** @return array<string, mixed> */
    private function commandArguments(DispatchOperand $call, object $input, ScriptRange $range): array
    {
        $parameters = $this->parameters($call, $range);
        $arguments = [];

        foreach ($call->arguments as $argument) {
            $parameter = $parameters[$argument->name];
            $type = $parameter->type();
            $value = $argument->literal;

            if ($this->hasLiteralArgument($argument)) {
                $value = $this->literal($value, $type, $range);
            } else {
                $value = ScriptCatalogue::field($input, implode('.', $argument->path));
            }

            $arguments[$argument->name] = $value;
        }

        return $arguments;
    }

    /** @return list<DispatchArgument> */
    private function parsedArguments(string $body, ScriptRange $range): array
    {
        $arguments = [];
        $cursor = 0;

        while ($cursor < strlen($body)) {
            $hasArgument = preg_match(self::ARGUMENT, $body, $match, PREG_UNMATCHED_AS_NULL, $cursor) === 1;

            if (! $hasArgument) {
                throw self::invalid($range);
            }

            $cursor += strlen($match[0]);
            $name = $match[1];

            if ($this->hasDuplicateArgument($arguments, $name)) {
                throw self::invalid($range);
            }

            $path = [];
            $literal = null;

            if ($match[2] !== null) {
                $path = explode('.', $match[2]);
            } elseif ($match['literal'] !== null) {
                $literal = self::decodeLiteral($match['literal'], $range);
            }

            $arguments[$name] = new DispatchArgument($name, $path, $literal);
        }

        return array_values($arguments);
    }

    /**
     * @param  array<string, ReflectedParameter>  $parameters
     * @param  array<string, DeclaredType>  $fields
     * @return array<string, true>
     */
    private function assertArguments(DispatchOperand $call, array $parameters, array $fields, ScriptRange $range): array
    {
        $supplied = [];

        foreach ($call->arguments as $argument) {
            $parameter = $parameters[$argument->name] ?? throw self::invalid($range);
            $supplied[$argument->name] = true;
            $type = $parameter->type();

            if ($this->hasLiteralArgument($argument)) {
                $this->literal($argument->literal, $type, $range);

                continue;
            }

            $path = implode('.', $argument->path);
            $field = $fields[$path] ?? throw self::invalid($range);

            if ($this->hasIncompatibleInput($field, $type)) {
                throw self::invalid($range);
            }
        }

        return $supplied;
    }

    /** @param  array<array-key, mixed>  $supplied */
    private function hasMissingRequiredArgument(
        array $supplied,
        string $name,
        \App\Support\Reflection\ReflectedParameter $parameter,
    ): bool
    {
        return ! isset($supplied[$name]) && ! $parameter->isOptional();
    }

    private function acceptsArgument(\App\Support\Reflection\DeclaredType $type, mixed $value): bool
    {
        return $type->accepts($value) || ($type->isNamedAs('float') && is_int($value));
    }

    /** @param  \App\Support\Reflection\Reflector<*>  $declaration */
    private function canReadEnumValue(\App\Support\Reflection\Reflector $declaration, mixed $value): bool
    {
        return $declaration->isEnum() && (is_string($value) || is_int($value));
    }

    private function matchesEnumCase(
        \App\Support\Reflection\ReflectedEnumCase $case,
        int|string $value,
        \UnitEnum $member,
    ): bool
    {
        return $case->name() === $value || ($member instanceof BackedEnum && $member->value === $value);
    }

    /**
     * @param  \App\Support\Reflection\Reflector<*>  $declaration
     * @phpstan-assert-if-true =array<array-key, mixed> $value
     */
    private function hasValueFields(mixed $value, \App\Support\Reflection\Reflector $declaration): bool
    {
        return is_array($value) && self::isValueClass($declaration);
    }

    private function hasUnexpectedNull(bool $allowsNull, \App\Support\Reflection\DeclaredType $type): bool
    {
        return $allowsNull && ! $type->allowsNull;
    }

    private function hasLiteralArgument(\Domain\Scripts\Data\DispatchArgument $argument): bool
    {
        return $argument->path === [];
    }

    /** @param  array<array-key, mixed>  $arguments */
    private function hasDuplicateArgument(array $arguments, string|null $name = null): bool
    {
        return isset($arguments[$name]);
    }

    /** @param  \PhpOption\Option<*>  $type */
    private function hasIncompatibleInput(\App\Support\Reflection\DeclaredType $field, \PhpOption\Option $type): bool
    {
        return ! $field->isNamed() || ! $this->isInputAccepted($type, $field->name(), $field->allowsNull);
    }
}
