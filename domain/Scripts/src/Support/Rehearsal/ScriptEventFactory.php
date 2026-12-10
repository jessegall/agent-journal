<?php

declare(strict_types=1);

namespace Domain\Scripts\Support\Rehearsal;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Domains\ScriptCatalogue;
use App\Deprecated\States\Contracts\Events\Event;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use BackedEnum;
use DateTimeImmutable;
use DateTimeInterface;
use Domain\Scripts\Data\ScriptScenarioStep;
use Domain\Scripts\Exceptions\ScriptInputRefused;
use Error;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Exceptions\CannotCreateData;

/**
 * @deprecated
 */
final readonly class ScriptEventFactory
{
    public function __construct(private ScriptCatalogue $catalogue, private ReflectorFactory $reflectors) {}

    public function event(ScriptScenarioStep $step): Event
    {
        $prefixLength = strlen('EVENT ');
        $key = substr($step->trigger, $prefixLength);
        $class = $this->catalogue->events()[$key] ?? throw ScriptInputRefused::invalidScenario();
        $arguments = $step->payloadFields();

        try {
            $arguments = $this->typedArguments($class, $arguments);

            return new $class(...$arguments);
        } catch (Error|CannotCreateData) {
            throw ScriptInputRefused::invalidScenario();
        }
    }

    private function field(string $class, mixed $value): mixed
    {
        if ($this->hasActorReferenceFields($value, $class)) {
            $type = $value['type'] ?? null;
            $id = $value['id'] ?? null;

            if ($this->hasInvalidActorIdentity($type, $id)) {
                throw ScriptInputRefused::invalidScenario();
            }

            return ActorReference::fromStored($type, $id);
        }

        if ($this->hasDataFields($value, $class)) {
            return $class::from($value);
        }

        if ($this->hasDateTimeText($value, $class)) {
            return DateTimeImmutable::createFromFormat(DateTimeInterface::ATOM, $value);
        }

        if ($this->hasEnumValue($value, $class)) {
            return $class::from($value);
        }

        return $value;
    }

    /**
     * @param  class-string<Event>  $class
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function typedArguments(string $class, array $arguments): array
    {
        foreach ($this->reflectors->make($class)->constructor() as $constructor) {
            foreach ($constructor->parameters() as $parameter) {
                $name = $parameter->name();

                if (! $this->hasArgument($name, $arguments)) {
                    continue;
                }

                foreach ($parameter->type() as $type) {
                    if ($type->accepts($arguments[$name])) {
                        continue;
                    }

                    foreach ($type->classNames() as $field) {
                        $arguments[$name] = $this->field($field, $arguments[$name]);

                        if ($type->accepts($arguments[$name])) {
                            break;
                        }
                    }
                }
            }
        }

        return $arguments;
    }

    /** @phpstan-assert-if-true =array<array-key, mixed> $value */
    private function hasActorReferenceFields(mixed $value, string $class): bool
    {
        return is_array($value) && $class === ActorReference::class;
    }

    /**
     * @phpstan-assert-if-false =string $type
     * @phpstan-assert-if-false =string $id
     */
    private function hasInvalidActorIdentity(mixed $type, mixed $id): bool
    {
        return ! is_string($type) || ! is_string($id);
    }

    /** @phpstan-assert-if-true =array<array-key, mixed> $value */
    private function hasDataFields(mixed $value, string $class): bool
    {
        return is_array($value) && ($this->reflectors->is($class, Data::class) || $this->reflectors->is($class, Dto::class));
    }

    /** @phpstan-assert-if-true =string $value */
    private function hasDateTimeText(mixed $value, string $class): bool
    {
        return is_string($value) && ($class === DateTimeInterface::class || $class === DateTimeImmutable::class);
    }

    private function hasEnumValue(mixed $value, string $class): bool
    {
        return (is_string($value) || is_int($value)) && $this->reflectors->is($class, BackedEnum::class);
    }

    /** @param  array<array-key, mixed>  $arguments */
    private function hasArgument(string $name, array $arguments): bool
    {
        return array_key_exists($name, $arguments);
    }
}
