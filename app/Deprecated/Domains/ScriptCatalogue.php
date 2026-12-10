<?php

declare(strict_types=1);

namespace App\Deprecated\Domains;

use App\Agents\Contracts\HookInput;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Domains\Contracts\DomainAvailability;
use App\Deprecated\Drivers\Hooks\NativeHookObservation;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Inputs\Contracts\HookHandler;
use App\Deprecated\States\ScriptEventCatalogue;
use App\Deprecated\Support\CommandRegistry;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedProperty;
use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Domains\ScriptClassRegistry;
use App\Deprecated\Domains\DomainEntry;

/**
 * @deprecated
 */
final readonly class ScriptCatalogue
{
    private const int FIELD_DEPTH_LIMIT = 4;

    public function __construct(
        private ScriptEventCatalogue $events,
        private CommandRegistry $commands,
        private DomainRegistry $domains,
        private DomainAvailability $availability,
        private ReflectorFactory $reflectors,
        private ScriptClassRegistry $classes,
    ) {}

    /**
     * @return array<string, class-string<Event>>
     */
    public function events(): array
    {
        return array_filter($this->events->events, $this->isEventEnabled(...));
    }

    public function acceptsEvent(Event $event): bool
    {
        return isset($this->events()[self::nameOf($event::class)]);
    }

    private function isEventEnabled(string $event): bool
    {
        $owner = $this->ownerOf($event);

        return $owner === null || $this->availability->isEnabled($owner->name);
    }

    public function offersFrom(string $owner): bool
    {
        return $this->availability->isEnabled($owner);
    }

    /**
     * Whether a script may name the event group: core's, or one of an enabled domain.
     */
    private function isOfferedGroup(string $group): bool
    {
        $owner = $this->ownerOf($group);

        return $owner === null || $this->availability->isEnabled($owner->name);
    }

    /**
     * Whether scripts can run the registered command under its policy.
     *
     * @phpstan-assert-if-true class-string<Command<mixed>> $command
     */
    private function isScriptCommand(string $command): bool
    {
        return $this->reflectors->isSubclassOf($command, Command::class)
            && $this->classes->has($command)
            && $this->commands->has($command);
    }

    /**
     * Whether a script may name the command: core's, or one its enabled owner exports.
     */
    private function isOfferedCommand(string $command): bool
    {
        $owner = $this->ownerOf($command);

        if ($owner === null) {
            return true;
        }

        return $this->availability->isEnabled($owner->name);
    }

    /**
     * Whether a field of this type has fields of its own a script reaches through: a known class that is always there.
     */
    private function opensFields(DeclaredType $type): bool
    {
        return $type->namesClass() && ! $type->allowsNull && $this->reflectors->find($type->name())->isDefined();
    }

    /**
     * Whether the property is a field a script reads: public, of the instance, read-only and without hooks.
     */
    private static function isPlainField(ReflectedProperty $property): bool
    {
        return $property->isPublic() && ! $property->isStatic() && $property->isReadOnly() && ! $property->hasHooks();
    }

    private function ownerOf(string $class): DomainEntry|null
    {
        return array_find($this->domains->all(), fn (DomainEntry $domain) => $domain->ownsName($class));
    }

    /**
     * @return array<string, class-string<Event>>
     */
    public function eventGroups(): array
    {
        $groups = [];

        foreach ($this->events() as $event) {
            $groups = array_replace($groups, $this->eventGroupsOf($event));
        }

        ksort($groups);

        return $groups;
    }

    /**
     * @return array<string, class-string<Event>>
     */
    public function eventTriggers(): array
    {
        $events = $this->events();
        $groups = $this->eventGroups();

        return [
            ...$events,
            ...$groups,
        ];
    }

    /**
     * @return array<string, class-string<Command<mixed>>>
     */
    public function commands(): array
    {
        $commands = [];

        foreach (array_keys($this->commands->handlerMap()) as $command) {
            if ($this->isOfferedScriptCommand($command)) {
                $commands[self::nameOf($command)] = $command;
            }
        }

        ksort($commands);

        return $commands;
    }

    /**
     * @return array<string, class-string<HookInput>>
     */
    public function hooks(): array
    {
        $hooks = [NativeHookObservation::TRIGGER => NativeHookObservation::class];

        $handler = $this->reflectors->make(HookHandler::class);

        foreach ($handler->declaredPublicInstanceMethods() as $method) {
            foreach ($method->firstParameterClass() as $class) {
                if ($this->reflectors->is($class, HookInput::class)) {
                    $hooks[substr($method->name(), 2)] = $class;
                }
            }
        }

        return $hooks;
    }

    public static function field(object $input, string $path): mixed
    {
        $members = explode('.', $path);

        return array_reduce(
            $members,
            static fn (mixed $value, string $member): mixed => $value->$member,
            $input,
        );
    }

    public static function nameOf(string $class): string
    {
        $qualified = 'Core.'.substr($class, 4);

        if (self::isDomainClass($class)) {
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
        if ($this->isOutermostCommand($depth)) {
            return [];
        }

        return $this->declaredFieldTypes($class, $depth);
    }

    /**
     * @param  class-string<Event>  $event
     * @return array<string, class-string<Event>>
     */
    private function eventGroupsOf(string $event): array
    {
        $groups = [];
        $type = $this->reflectors->make($event);

        foreach ($type->interfaces() as $interface) {
            $group = $interface->name();

            if (! $this->reflectors->isSubclassOf($group, Event::class)) {
                continue;
            }

            if ($this->isOfferedGroup($group)) {
                $groups[self::nameOf($group)] = $group;
            }
        }

        return $groups;
    }

    /**
     * @param  class-string  $class
     * @return array<string, DeclaredType>
     */
    private function declaredFieldTypes(string $class, int $depth): array
    {
        $fields = [];

        $object = $this->reflectors->make($class);

        foreach ($object->properties() as $property) {
            if (! self::isPlainField($property)) {
                continue;
            }

            foreach ($property->type() as $type) {
                $name = $property->name();
                $fields[$name] = $type;

                if ($this->opensFields($type)) {
                    foreach ($this->fieldTypes($type->className(), $depth - 1) as $path => $member) {
                        $fields["{$name}.{$path}"] = $member;
                    }
                }
            }
        }

        return $fields;
    }

    private static function isDomainClass(string $class): bool
    {
        return str_starts_with($class, 'Domain\\');
    }

    /** @phpstan-assert-if-true =class-string<Command<mixed>> $command */
    private function isOfferedScriptCommand(string $command): bool
    {
        return $this->isScriptCommand($command) && $this->isOfferedCommand($command);
    }

    private function isOutermostCommand(int $depth): bool
    {
        return $depth === 0;
    }
}
