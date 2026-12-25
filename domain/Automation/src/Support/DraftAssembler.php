<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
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
        private TriggerRegistry $triggers,
        private AutomationAccess $access,
        private DraftGapFinder $gaps,
        private AutomationNamer $names,
        private ServiceRegistry $services,
    ) {}

    /**
     * The draft as an automation can take it over; refused while something is left or somebody may not do what it does.
     *
     * @throws ValidationException
     */
    public function assemble(AutomationDraft $draft, Actor $presser): DraftedAutomation
    {
        $definition = $draft->definition();

        $place = $draft->homeReference();

        $this->gaps->assertNone($definition, $place);

        $data = CreateAutomationData::validateAndCreate($this->valuesOf($draft, $definition));
        $maker = $this->actors->actorOf($draft->actor_id);
        $editor = $draft->agent_actor_id->map($this->actors->actorOf(...))->getOrElse($presser);
        $drafted = $this->actions->chosenBy($maker, $data->action, $place);

        foreach (self::eachOnce($maker, $editor, $presser) as $actor) {
            $this->triggers->assertFits($data->trigger, $actor, $place);

            $this->access->assertMaySetCheck($actor, $data->trigger);
        }

        return new DraftedAutomation(
            $data,
            $drafted,
            $maker,
            $editor,
            $presser,
            $draft->set_from,
            $this->services->settledIn($definition->services(), $place),
        );
    }

    /**
     * The values a new automation is made with, with a name from what it does when nobody gave it one.
     *
     * @param  AutomationDraft  $draft
     * @param  DraftDefinition  $definition
     * @return array<string, mixed>
     */
    private function valuesOf(AutomationDraft $draft, DraftDefinition $definition): array
    {
        $key = $definition->actionKey()->get();
        $input = $definition->input(DraftGapFinder::inputNames($this->actions->available($key)));

        return [
            'title' => $this->names->nameOf($definition),
            'place' => $draft->place,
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
