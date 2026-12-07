<?php

declare(strict_types=1);

namespace Domain\Scripts\Support\Rehearsal;

use App\Actors\ActorReference;
use Domain\Scripts\Exceptions\ScriptInputRefused;
use Domain\Scripts\Data\ScriptScenarioStep;
use App\Domains\ScriptCatalogue;
use App\States\Contracts\Events\Event;
use App\Support\Reflection\Contracts\ReflectorFactory;
use BackedEnum;
use DateTimeImmutable;
use DateTimeInterface;
use Error;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Exceptions\CannotCreateData;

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
        if (is_array($value) && $class === ActorReference::class) {
            $type = $value['type'] ?? null;
            $id = $value['id'] ?? null;

            if (! is_string($type) || ! is_string($id)) {
                throw ScriptInputRefused::invalidScenario();
            }

            return ActorReference::fromStored($type, $id);
        }

        if (is_array($value) && ($this->reflectors->is($class, Data::class) || $this->reflectors->is($class, Dto::class))) {
            return $class::from($value);
        }

        if (is_string($value) && ($class === DateTimeInterface::class || $class === DateTimeImmutable::class)) {
            return DateTimeImmutable::createFromFormat(DateTimeInterface::ATOM, $value);
        }

        if ((is_string($value) || is_int($value)) && $this->reflectors->is($class, BackedEnum::class)) {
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

                if (! array_key_exists($name, $arguments)) {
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
}
