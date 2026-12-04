<?php

declare(strict_types=1);

namespace App\Scripts;

use App\Agents\Contracts\HookInput;
use App\Drivers\Hooks\NativeHookObservation;
use App\Bus\Contracts\Command;
use App\Domains\Contracts\DomainAvailability;
use App\Domains\DomainEntry;
use App\Domains\DomainRegistry;
use App\States\Contracts\Events\Event;
use App\States\Inputs\Contracts\HookHandler;
use App\Support\CommandRegistry;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\Contracts\ReflectorFactory;

final readonly class ScriptCatalogue
{
    private const int FIELD_DEPTH_LIMIT = 4;

    public function __construct(
        private ScriptEventExports $events,
        private CommandRegistry $commands,
        private DomainRegistry $domains,
        private DomainAvailability $availability,
        private ReflectorFactory $reflectors,
    ) {}

    /** @return array<string, class-string<Event>> */
    public function events(): array
    {
        return array_filter($this->events->events, $this->isEventEnabled(...));
    }

    private function isEventEnabled(string $event): bool
    {
        $owner = $this->ownerOf($event);

        return $owner === null || $this->availability->isEnabled($owner->name);
    }

    private function ownerOf(string $class): DomainEntry|null
    {
        return array_find($this->domains->all(), fn (DomainEntry $domain) => $domain->ownsName($class));
    }

    /** @return array<string, class-string<Event>> */
    public function eventGroups(): array
    {
        $groups = [];

        foreach ($this->events() as $event) {
            $type = $this->reflectors->make($event);

            foreach ($type->interfaces() as $interface) {
                $group = $interface->name();

                if (! $this->reflectors->isSubclassOf($group, Event::class)) {
                    continue;
                }

                $owner = $this->ownerOf($group);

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
            if (! $this->reflectors->isSubclassOf($command, Command::class)
                || $this->commands->applicationAuthorizeOf($command)->isEmpty()) {
                continue;
            }

            $owner = $this->ownerOf($command);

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
        $hooks = [NativeHookObservation::TRIGGER => NativeHookObservation::class];

        $handler = $this->reflectors->make(HookHandler::class);

        foreach ($handler->methods() as $method) {
            foreach ($method->firstParameterClass() as $class) {
                if ($this->reflectors->is($class, HookInput::class)) {
                    $hooks[substr($method->name(), 2)] = $class;
                }
            }
        }

        return $hooks;
    }

    public static function nameOf(string $class): string
    {
        $qualified = 'Core.'.substr($class, 4);

        if (str_starts_with($class, 'Domain\\')) {
            $qualified = substr($class, 7);
        }

        return str_replace('\\', '.', $qualified);
    }

    /**
     * @param  class-string  $class
     * @return list<string>
     */
    public function fieldsOf(string $class): array
    {
        return array_keys($this->fieldTypes($class, self::FIELD_DEPTH_LIMIT));
    }

    /**
     * @param  class-string  $class
     * @return array<string, DeclaredType>
     */
    public function fieldTypes(string $class, int $depth = self::FIELD_DEPTH_LIMIT): array
    {
        $fields = [];

        if ($depth === 0) {
            return $fields;
        }

        $object = $this->reflectors->make($class);

        foreach ($object->properties() as $property) {
            if (! $property->isPublic() || $property->isStatic() || ! $property->isReadOnly() || $property->hasHooks()) {
                continue;
            }

            foreach ($property->type()->filter(fn (DeclaredType $type) => $type->isNamed()) as $type) {
                $name = $property->name();
                $fields[$name] = $type;

                if ($type->namesClass() && ! $type->allowsNull && $this->reflectors->find($type->name())->isDefined()) {
                    foreach ($this->fieldTypes($type->className(), $depth - 1) as $path => $member) {
                        $fields["{$name}.{$path}"] = $member;
                    }
                }
            }
        }

        return $fields;
    }
}
