<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Domains\Journal;
use App\Engine\Options\Option;
use Domain\Automation\Contracts\ExampleSource;
use Domain\Automation\Dto\AutomationExample;

/**
 * The examples of automations every domain brings, in the order their cards stand in.
 */
final readonly class ExampleRegistry
{
    public function __construct(
        private Journal $journal,
        private ActionRegistry $actions,
        private AutomationTriggers $triggers,
    ) {}

    /**
     * The examples whose event and action an installed domain supplies.
     *
     * @return list<AutomationExample>
     */
    public function all(): array
    {
        $actions = $this->actions->keys();
        $events = $this->triggers->keys();

        return collect($this->journal->extensions()->implementing(ExampleSource::class)->make())
            ->flatMap(static fn (ExampleSource $source): array => $source->examples())
            ->filter(self::isAvailable(?, $actions, $events))
            ->sortBy(static fn (AutomationExample $example): int => $example->position)
            ->values()
            ->all();
    }

    /**
     * The example with the key.
     *
     * @param  string  $key
     * @return Option<AutomationExample>
     */
    public function find(string $key): Option
    {
        $example = array_find($this->all(), static fn (AutomationExample $example): bool => $example->key === $key);

        return Option::fromValue($example);
    }

    /**
     * Whether what it waits for and what it does are both installed.
     *
     * @param  AutomationExample  $example
     * @param  list<string>  $actions  the keys of the installed actions
     * @param  list<string>  $events  the keys of the installed events
     * @return bool
     */
    private static function isAvailable(AutomationExample $example, array $actions, array $events): bool
    {
        if (! in_array($example->actionKey, $actions, strict: true)) {
            return false;
        }

        return $example->trigger
            ->eventKey()
            ->map(static fn (string $event): bool => in_array($event, $events, strict: true))
            ->getOrElse(true);
    }
}
