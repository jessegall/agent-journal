<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use Domain\Automation\Commands\CreateAutomationDraft\CreateAutomationDraftCommand;
use Domain\Automation\Data\ActionDescriptionData;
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
            'examples' => $this->cardsOf($this->catalogue->all()),
            'createHref' => ReaderActionAddress::withoutRecord(CreateAutomationDraftCommand::class),
            'askHref' => route('automation_wishes.store'),
        ]);
    }

    /**
     * The cards of the first examples.
     *
     * @param  int  $count
     * @return list<AutomationExampleData>
     */
    public function firstExamples(int $count): array
    {
        return $this->cardsOf(array_slice($this->catalogue->all(), 0, $count));
    }

    /**
     * Each example as a card. The actions and icons are read once for all of them.
     *
     * @param  list<AutomationExample>  $examples
     * @return list<AutomationExampleData>
     */
    private function cardsOf(array $examples): array
    {
        return array_map(self::cardOf(?, $this->actions->descriptions(), $this->triggers->icons()), $examples);
    }

    /**
     * The card of the example.
     *
     * @param  AutomationExample  $example
     * @param  array<string, ActionDescriptionData>  $actions  what each action says of itself, by its key
     * @param  array<string, Icon>  $icons  the icon of each event, by its key
     * @return AutomationExampleData
     */
    private static function cardOf(AutomationExample $example, array $actions, array $icons): AutomationExampleData
    {
        $action = $actions[$example->actionKey];

        return AutomationExampleData::builder()
            ->key($example->key)
            ->icon($example->icon)
            ->tone($example->tone)
            ->tabs($example->tabs)
            ->name($example->text('name'))
            ->line($example->text('line'))
            ->whenIcon(self::whenIconOf($example, $icons))
            ->when($example->text('when'))
            ->actionIcon($action->icon)
            ->action($action->label)
            ->service($example->shownService())
            ->build();
    }

    /**
     * The icon of what it waits for: that of its event, or of the type of trigger.
     *
     * @param  AutomationExample  $example
     * @param  array<string, Icon>  $icons  the icon of each event, by its key
     * @return Icon
     */
    private static function whenIconOf(AutomationExample $example, array $icons): Icon
    {
        return Option::fromValue($example->trigger['key'] ?? null)
            ->flatMap(Option::fromArraysValue($icons, ?))
            ->getOrElse($example->triggerType()->icon());
    }
}
