<?php

declare(strict_types=1);

namespace App\Engine\Triggers;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\EventSourceRegistry;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use App\Engine\States\Enums\HookType;
use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\ActorTrigger;
use App\Engine\Triggers\Contracts\BeforeTool;
use App\Engine\Triggers\Contracts\RoutedTrigger;
use App\Engine\Triggers\Contracts\Trigger;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\Exceptions\TriggerConflict;
use App\Engine\Triggers\Exceptions\TriggerUnfit;
use App\Enums\Icon;
use Illuminate\Container\Attributes\Scoped;

/**
 * The triggers of the engine and the running domains.
 */
#[Scoped]
final class TriggerRegistry
{
    /**
     * The classes by their key, once checked.
     *
     * @var array<string, JournalClass<Trigger>>
     */
    private array $classes;

    /**
     * The keys by what they listen to.
     *
     * @var array<string, list<string>>
     */
    private array $sources;

    public function __construct(private readonly Journal $journal, private readonly EventSourceRegistry $events) {}

    /**
     * The trigger of the key; none when no running domain gives it.
     *
     * @param  string  $key
     * @return Option<Trigger>
     */
    public function find(string $key): Option
    {
        return Option::fromArraysValue($this->classes(), $key)
            ->map(static fn (JournalClass $entry): Trigger => $entry->make());
    }

    /**
     * Whether the trigger of the key is installed and is of the contract, without making it.
     *
     * @param  string  $key
     * @param  class-string  $contract
     * @return bool
     */
    public function isOfType(string $key, string $contract): bool
    {
        return Option::fromArraysValue($this->classes(), $key)
            ->filter(static fn (JournalClass $entry): bool => $entry->is($contract))
            ->isDefined();
    }

    /**
     * What names the installed trigger of the key.
     */
    public function definitionOf(string $key): TriggeredOn
    {
        return $this->classes()[$key]->attribute(TriggeredOn::class);
    }

    /**
     * The class a saved condition of the key is; none when no running domain gives the trigger.
     *
     * @param  string  $key
     * @return Option<class-string<TriggerConditionData>>
     */
    public function conditionOf(string $key): Option
    {
        return Option::fromArraysValue($this->classes(), $key)
            ->map(static fn (JournalClass $entry): string => $entry->attribute(TriggeredOn::class)->condition);
    }

    /**
     * The keys that listen to the event, command or hook.
     *
     * @param  class-string<BusMessage>|HookType  $source
     * @return list<string>
     */
    public function keysOn(string|HookType $source): array
    {
        $this->sources ??= $this->keysBySource();

        return $this->sources[self::sourceName($source)] ?? [];
    }

    /**
     * The installed keys.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        return array_keys($this->classes());
    }

    /**
     * The installed keys of what happens to an agent, which a skill or an agent can wait for.
     *
     * @return list<string>
     */
    public function agentKeys(): array
    {
        return array_values(array_filter($this->keys(), $this->happensToAgent(...)));
    }

    /**
     * Whether the trigger of the key is installed and happens to an agent.
     */
    public function happensToAgent(string $key): bool
    {
        return Option::fromArraysValue($this->classes(), $key)
            ->filter(static fn (JournalClass $entry): bool => $entry->is(ActorTrigger::class) || $entry->is(BeforeTool::class))
            ->isDefined();
    }

    /**
     * The words of each key, in the language of the request.
     *
     * @return array<string, string>
     */
    public function labels(): array
    {
        return array_map(static fn (JournalClass $entry): string => __($entry->attribute(TriggeredOn::class)->label), $this->classes());
    }

    /**
     * The icon of each key.
     *
     * @return array<string, Icon>
     */
    public function icons(): array
    {
        return array_map(static fn (JournalClass $entry): Icon => $entry->attribute(TriggeredOn::class)->icon, $this->classes());
    }

    /**
     * @return array<string, JournalClass<Trigger>>
     */
    private function classes(): array
    {
        return $this->classes ??= $this->checkedClasses();
    }

    /**
     * @return array<string, JournalClass<Trigger>>
     */
    private function checkedClasses(): array
    {
        $classes = $this->journal->extensions()
            ->implementing(Trigger::class)
            ->keyedBy(TriggeredOn::class, 'key', TriggerConflict::twoClasses(...));

        array_walk($classes, $this->assertFits(...));

        return $classes;
    }

    /**
     * @return array<string, list<string>>
     */
    private function keysBySource(): array
    {
        $sources = [];

        foreach ($this->classes() as $key => $entry) {
            $sources[self::sourceName($entry->attribute(TriggeredOn::class)->source)][] = $key;
        }

        return $sources;
    }

    /**
     * Refuses a trigger whose source cannot serve what it does.
     *
     * @param  JournalClass<Trigger>  $entry
     * @return void
     */
    private function assertFits(JournalClass $entry): void
    {
        $definition = $entry->attribute(TriggeredOn::class);
        $source = $definition->source;

        if (! Reflector::matchesType($definition->condition, TriggerConditionData::class)) {
            throw TriggerUnfit::condition($entry->name);
        }

        if (is_string($source) && ! Reflector::matchesType($source, BusMessage::class)) {
            throw TriggerUnfit::source($entry->name, 'an event or a command');
        }

        if ($entry->is(BeforeTool::class) && $source !== HookType::ToolRequested) {
            throw TriggerUnfit::source($entry->name, 'the hook before a tool');
        }

        if ($entry->is(RoutedTrigger::class) && ! $this->isRouted($source)) {
            throw TriggerUnfit::source($entry->name, 'an event with facts');
        }
    }

    /**
     * Whether the source is an event a domain gives the facts of.
     *
     * @param  class-string<BusMessage>|HookType  $source
     * @return bool
     */
    private function isRouted(string|HookType $source): bool
    {
        return is_string($source) && $this->events->hasSource($source);
    }

    /**
     * The name a source is indexed by; a hook never shares one with a class.
     *
     * @param  class-string<BusMessage>|HookType  $source
     * @return string
     */
    private static function sourceName(string|HookType $source): string
    {
        if ($source instanceof HookType) {
            return "hook:{$source->value}";
        }

        return $source;
    }
}
