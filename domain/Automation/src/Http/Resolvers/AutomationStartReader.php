<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use Domain\Automation\Commands\CreateAutomationDraft\CreateAutomationDraftCommand;
use Domain\Automation\Data\AutomationExampleData;
use Domain\Automation\Data\AutomationStartData;
use Domain\Automation\Data\ExampleTabData;
use Domain\Automation\Dto\AutomationExample;
use Domain\Automation\Http\Support\AutomationHomePages;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\ExampleCatalogue;
use Domain\Automation\Support\TriggerRegistry;

/**
 * Reads what a new automation can start from.
 */
final readonly class AutomationStartReader
{
    public function __construct(
        private CurrentActor $current,
        private AutomationHomePages $homes,
        private ExampleCatalogue $catalogue,
        private ActionRegistry $actions,
        private TriggerRegistry $triggers,
    ) {}

    /**
     * The chats of the viewer and the examples.
     */
    public function read(): AutomationStartData
    {
        return AutomationStartData::from([
            'places' => $this->homes->startPlaces($this->current->actor()),
            'tabs' => ExampleTabData::listed(),
            'examples' => $this->examples(),
            'createHref' => ReaderActionAddress::withoutRecord(CreateAutomationDraftCommand::class),
            'askHref' => route('automations.ask'),
        ]);
    }

    /**
     * Each example as a card.
     *
     * @return list<AutomationExampleData>
     */
    public function examples(): array
    {
        return array_map($this->cardOf(...), $this->catalogue->all());
    }

    /**
     * The card of the example.
     */
    private function cardOf(AutomationExample $example): AutomationExampleData
    {
        $action = $this->actions->actionOf($example->actionKey)->describe();

        return AutomationExampleData::from([
            'key' => $example->key,
            'icon' => $example->icon,
            'tone' => $example->tone,
            'tabs' => $example->tabs,
            'name' => $example->text('name'),
            'line' => $example->text('line'),
            'whenIcon' => $this->whenIconOf($example),
            'when' => $example->text('when'),
            'actionIcon' => $action->icon,
            'action' => $action->label,
            'service' => $example->services[0] ?? null,
        ]);
    }

    /**
     * The icon of what it waits for: that of its event, or of the type of trigger.
     */
    private function whenIconOf(AutomationExample $example): Icon
    {
        return Option::fromValue($example->trigger['key'] ?? null)
            ->flatMap(fn (string $key): Option => Option::fromArraysValue($this->triggers->icons(), $key))
            ->getOrElse($example->triggerType()->icon());
    }
}
