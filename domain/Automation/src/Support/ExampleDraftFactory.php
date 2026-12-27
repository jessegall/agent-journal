<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Automation\Contracts\FillsInInput;
use Domain\Automation\Dto\AutomationExample;
use Domain\Automation\Enums\ChangePermission;
use Domain\Automation\Enums\TriggerType;

/**
 * Fills in a draft from an example, for the place it will run in: its agent, its project and its integrations.
 */
final readonly class ExampleDraftFactory
{
    public function __construct(
        private ExampleRegistry $examples,
        private ActionRegistry $actions,
        private CheckRunnerRegistry $runners,
        private ServiceRegistry $services,
    ) {}

    /**
     * The fields the example gives; none when it is not there.
     *
     * @param  Actor  $actor
     * @param  RecordReference  $place
     * @param  Option<string>  $key
     * @return array<string, mixed>
     */
    public function fieldsOf(Actor $actor, RecordReference $place, Option $key = new None()): array
    {
        foreach ($key->flatMap($this->examples->find(...)) as $example) {
            return array_filter([
                'title' => $example->text('name'),
                'trigger' => $this->triggerOf($example, $actor, $place),
                'action' => [
                    'key' => $example->actionKey,
                    'input' => $this->inputOf($example, $actor, $place),
                ],
                'integrations' => $this->servicesOf($example, $place),
            ]);
        }

        return [];
    }

    /**
     * When it runs; a command runs in the folder of the place, which stays open when the place has none.
     *
     * @param  AutomationExample  $example
     * @param  Actor  $actor
     * @param  RecordReference  $place
     * @return array<string, mixed>
     */
    private function triggerOf(AutomationExample $example, Actor $actor, RecordReference $place): array
    {
        $fields = $example->trigger->formFields();

        if (! $example->trigger->type->is(TriggerType::Check)) {
            return $fields;
        }

        foreach ($this->runners->ownChoice($actor, $place) as $folder) {
            return [
                ...$fields,
                'target' => $folder->value,
            ];
        }

        return $fields;
    }

    /**
     * What its action works with: the texts of the example, and what the place gives.
     *
     * @param  AutomationExample  $example
     * @param  Actor  $actor
     * @param  RecordReference  $place
     * @return array<string, string>
     */
    private function inputOf(AutomationExample $example, Actor $actor, RecordReference $place): array
    {
        $input = $example->input();
        $action = $this->actions->actionOf($example->actionKey);

        if ($action instanceof FillsInInput) {
            return $action->filledIn($actor, $place, $input);
        }

        return $input;
    }

    /**
     * The integrations the example uses: those the owner of the place has, and by their name those still to connect.
     *
     * @param  AutomationExample  $example
     * @param  RecordReference  $place
     * @return array<string, array<string, string>>
     */
    private function servicesOf(AutomationExample $example, RecordReference $place): array
    {
        $references = $this->services->referencesFor($example->services, $place);

        return array_fill_keys($references, ['changes' => ChangePermission::Ask->value]);
    }
}
