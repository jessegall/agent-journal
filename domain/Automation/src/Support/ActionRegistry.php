<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use Domain\Automation\Attributes\ActionKey;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Data\ActionChoiceData;
use Domain\Automation\Data\ActionData;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Exceptions\RegistrationConflict;

/**
 * The actions of the domains that are on, by their key.
 */
final readonly class ActionRegistry
{
    public function __construct(private Journal $journal) {}

    /**
     * What the actor chose, for themselves; refused when no domain supplies the action, or when it cannot work with the
     * values.
     */
    public function chosenBy(Actor $actor, ActionChoiceData $choice): ActionData
    {
        $this->actionOf($choice->key)->assertTakes($choice->input);

        return ActionData::chosenFor($actor->actorId(), $choice);
    }

    /**
     * The action with the key; refused while the domain that supplies it is off.
     */
    public function actionOf(string $key): Action
    {
        $byKey = $this->journal->extensions()
            ->implementing(Action::class)
            ->keyedBy(ActionKey::class, 'value', RegistrationConflict::twoClasses(...));

        return Option::fromArraysValue($byKey, $key)
            ->getOrThrow(AutomationRefused::actionUnavailable())
            ->make();
    }
}
