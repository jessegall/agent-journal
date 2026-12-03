<?php

declare(strict_types=1);

namespace App\Scripts;

use App\Agents\Contracts\HookInput;
use App\Bus\Contracts\Command;
use App\Domains\Contracts\DomainAvailability;
use App\Domains\DomainRegistry;
use App\States\Contracts\Events\Event;
use App\States\Inputs\Contracts\HookHandler;
use App\Support\CommandRegistry;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionProperty;

final readonly class ScriptCatalogue
{
    private const int FIELD_DEPTH_LIMIT = 4;

    public function __construct(
        private ScriptEventExports $events,
        private CommandRegistry $commands,
        private DomainRegistry $domains,
        private DomainAvailability $availability,
    ) {}

    /** @return array<string, class-string<Event>> */
    public function events(): array
    {
        return array_filter($this->events->events, function (string $event): bool {
            $owner = array_find($this->domains->all(), fn ($domain) => $domain->ownsName($event));

            return $owner === null || $this->availability->isEnabled($owner->name);
        });
    }

    /** @return array<string, class-string<Event>> */
    public function eventGroups(): array
    {
        $groups = [];

        foreach ($this->events() as $event) {
            foreach (new ReflectionClass($event)->getInterfaceNames() as $group) {
                if ($group === Event::class || ! is_subclass_of($group, Event::class)) {
                    continue;
                }

                $owner = array_find($this->domains->all(), fn ($domain) => $domain->ownsName($group));

                if ($owner === null || ($owner->exportsName($group) && $this->availability->isEnabled($owner->name))) {
                    $groups[self::nameOf($group)] = $group;
                }
            }
        }

        ksort($groups);

        return $groups;
    }

    /** @return array<string, class-string<Event>> */
    public function eventTriggers(): array
    {
        return [...$this->events(), ...$this->eventGroups()];
    }

    /** @return array<string, class-string<Command<mixed>>> */
    public function commands(): array
    {
        $commands = [];

        foreach (array_keys($this->commands->handlerMap()) as $command) {
            if ($this->commands->applicationAuthorizeOf($command)->isEmpty()) {
                continue;
            }

            $owner = array_find($this->domains->all(), fn ($domain) => $domain->ownsName($command));

            if ($owner === null || ($this->availability->isEnabled($owner->name)
                && $owner->exports->hasCommand($command))) {
                $commands[self::nameOf($command)] = $command;
            }
        }

        ksort($commands);

        return $commands;
    }

    /** @return array<string, class-string<HookInput>> */
    public function hooks(): array
    {
        $hooks = [];

        foreach (new ReflectionClass(HookHandler::class)->getMethods() as $method) {
            $type = $method->getParameters()[0]->getType();

            if ($type instanceof ReflectionNamedType && is_a($type->getName(), HookInput::class, true)) {
                $hooks[substr($method->name, 2)] = $type->getName();
            }
        }

        return $hooks;
    }

    public static function nameOf(string $class): string
    {
        $qualified = str_starts_with($class, 'Domain\\') ? substr($class, 7) : 'Core.'.substr($class, 4);

        return str_replace('\\', '.', $qualified);
    }

    /** @param class-string $class @return list<string> */
    public function fieldsOf(string $class): array
    {
        return array_keys(self::fieldTypes($class, self::FIELD_DEPTH_LIMIT));
    }

    /**
     * @param  class-string  $class
     * @return array<string, ReflectionNamedType>
     */
    public static function fieldTypes(string $class, int $depth = self::FIELD_DEPTH_LIMIT): array
    {
        $fields = [];

        if ($depth === 0) {
            return $fields;
        }

        foreach (new ReflectionClass($class)->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if ($property->isStatic() || ! $property->isReadOnly() || $property->getHooks() !== []) {
                continue;
            }

            $type = $property->getType();

            if (! $type instanceof ReflectionNamedType) {
                continue;
            }

            $fields[$property->name] = $type;

            if (! $type->isBuiltin() && ! $type->allowsNull() && class_exists($type->getName())) {
                foreach (self::fieldTypes($type->getName(), $depth - 1) as $path => $member) {
                    $fields[$property->name.'.'.$path] = $member;
                }
            }
        }

        return $fields;
    }
}
