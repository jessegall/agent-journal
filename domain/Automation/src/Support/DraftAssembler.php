<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Records\RecordReference;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Dto\DraftedAutomation;
use Domain\Automation\Models\AutomationDraft;
use Illuminate\Validation\ValidationException;

/**
 * Makes the definition of an automation from a complete draft, with everything checked that a new automation is checked
 * on: for who made the draft, for the agent that changed it and for who presses the button.
 */
final readonly class DraftAssembler
{
    public function __construct(
        private ActorResolver $actors,
        private ActionRegistry $actions,
        private AutomationTriggers $triggers,
        private ReachAccess $access,
        private DraftGapFinder $gaps,
        private AutomationNamer $names,
        private ServiceRegistry $services,
        private DraftAccess $draftAccess,
    ) {}

    /**
     * The draft as an automation can take it over; refused for another version than the draft has, for an agent that did
     * not make it, while something is left or while somebody may not do what it does.
     *
     * @param  AutomationDraft  $draft
     * @param  Actor  $presser
     * @param  int  $version  the version the presser saw
     * @return DraftedAutomation
     *
     * @throws ValidationException
     */
    public function assemble(AutomationDraft $draft, Actor $presser, int $version): DraftedAutomation
    {
        $draft->assertVersion($version);

        $this->draftAccess->assertMayStart($presser, $draft);

        $definition = $draft->definition();

        $place = $draft->homeReference();

        $data = $this->dataOf($definition, $place);
        $maker = $this->actors->actorOf($draft->actor_id);
        $editor = $draft->agent_actor_id->map($this->actors->actorOf(...))->getOrElse($presser);
        $action = $this->actions->chosenBy($maker, $data->action, $place);

        foreach (self::eachOnce($maker, $editor, $presser) as $actor) {
            $this->triggers->assertFits($data->trigger, $actor, $place);

            $this->access->assertMaySetCheck($actor, $data->trigger);
        }

        return new DraftedAutomation(
            $data,
            $action,
            $maker,
            $editor,
            $presser,
            $draft->set_from,
            $this->services->settledIn($definition->services(), $place),
        );
    }

    /**
     * What a new automation of the definition is made with in the place; refused while something is left.
     *
     * @param  DraftDefinition  $definition
     * @param  RecordReference  $place
     * @return CreateAutomationData
     *
     * @throws ValidationException
     */
    public function dataOf(DraftDefinition $definition, RecordReference $place): CreateAutomationData
    {
        $this->gaps->assertNone($definition, $place);

        return CreateAutomationData::validateAndCreate($this->valuesOf($definition, $place));
    }

    /**
     * The values a new automation is made with, with a name from what it does when nobody gave it one.
     *
     * @param  DraftDefinition  $definition
     * @param  RecordReference  $place
     * @return array<string, mixed>
     */
    private function valuesOf(DraftDefinition $definition, RecordReference $place): array
    {
        $key = $definition->actionKey()->get();
        $input = $definition->input(DraftGapFinder::inputNames($this->actions->available($key)));

        return [
            'title' => $this->names->nameOf($definition),
            'place' => $place->toText(),
            'trigger' => $definition->trigger(),
            'action' => [
                'key' => $key,
                'input' => $input,
            ],
            'limit' => $definition->limit(),
        ];
    }

    /**
     * The actors without the one who is named twice.
     *
     * @param  Actor  ...$actors
     * @return list<Actor>
     */
    private static function eachOnce(Actor ...$actors): array
    {
        $byId = [];

        foreach ($actors as $actor) {
            $byId[$actor->actorId()] = $actor;
        }

        return array_values($byId);
    }
}
