<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Automation\Attributes\ActionKey;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Contracts\ActsInHome;
use Domain\Automation\Contracts\ConfiguresAction;
use Domain\Automation\Contracts\OpensOnPass;
use Domain\Automation\Data\ActionData;
use Domain\Automation\Data\ActionDescriptionData;
use Domain\Automation\Data\ChosenActionData;
use Domain\Automation\Dto\ActionForm;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Exceptions\RegistrationConflict;
use Illuminate\Container\Attributes\Scoped;

/**
 * The actions of the domains that are on, by their key.
 */
#[Scoped]
final readonly class ActionRegistry
{
    public function __construct(private Journal $journal) {}

    /**
     * What the actor chose, for themselves; refused when no domain supplies the action, or when it cannot work with the
     * values.
     */
    public function chosenBy(Actor $actor, ChosenActionData $choice, RecordReference $place): ActionData
    {
        $action = $this->actionOf($choice->key);

        $chatId = $this->chatReachedBy($choice->key, $choice->input);

        if ($chatId->isDefined() && ! $action instanceof ActsInHome) {
            throw AutomationRefused::unavailableReach();
        }

        if ($action instanceof ConfiguresAction) {
            $configured = ChosenActionData::from([
                'key' => $choice->key,
                'input' => $action->choose($actor, $place, $choice->input),
            ]);

            return ActionData::chosenFor($actor->actorId(), $configured);
        }

        $action->assertTakes($choice->input);

        return ActionData::chosenFor($actor->actorId(), $choice);
    }

    /**
     * The action with the key; refused while the domain that supplies it is off.
     */
    public function actionOf(string $key): Action
    {
        return $this->available($key)->getOrThrow(AutomationRefused::actionUnavailable());
    }

    /**
     * The action with the key, when its domain supplies it.
     *
     * @param  string  $key
     * @return Option<Action>
     */
    public function available(string $key): Option
    {
        return Option::fromArraysValue($this->classes(), $key)
            ->map(static fn (JournalClass $class): Action => $class->make());
    }

    /**
     * The id of the chat the action reaches with the values; none when it reaches no other one, and while no domain
     * supplies it.
     *
     * @param  string  $key
     * @param  array<string, string>  $input
     * @return Option<string>
     */
    public function chatReachedBy(string $key, array $input): Option
    {
        return $this->available($key)
            ->flatMap(static fn (Action $action): Option => $action->chatField())
            ->flatMap(Option::fromArraysValue($input, ?));
    }

    /**
     * The id of the chat the draft reaches with the action it names; none when it names none that reaches another chat.
     *
     * @param  DraftDefinition  $definition
     * @return Option<string>
     */
    public function chatReachedByDraft(DraftDefinition $definition): Option
    {
        foreach ($definition->actionKey() as $key) {
            $names = DraftGapFinder::inputNames($this->available($key));

            return $this->chatReachedBy($key, $definition->input($names));
        }

        return None::create();
    }

    /**
     * The keys of the installed actions.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        return array_keys($this->classes());
    }

    /**
     * Every action, by its key.
     *
     * @return array<string, Action>
     */
    public function all(): array
    {
        return array_map(static fn (JournalClass $class): Action => $class->make(), $this->classes());
    }

    /**
     * The actions a user or an agent chooses from, by their key.
     *
     * @return array<string, Action>
     */
    public function offered(): array
    {
        return array_filter($this->all(), static fn (Action $action): bool => ! $action instanceof OpensOnPass);
    }

    /**
     * What each action says of itself, by its key.
     *
     * @return array<string, ActionDescriptionData>
     */
    public function descriptions(): array
    {
        return array_map(static fn (Action $action): ActionDescriptionData => $action->describe(), $this->all());
    }

    /**
     * The form of each action that has fields of its own, by its key.
     *
     * @return array<string, ActionForm>
     */
    public function forms(): array
    {
        return $this->formsOf(array_keys($this->all()));
    }

    /**
     * The form of each named action that has fields of its own, by its key.
     *
     * @param  list<string>  $keys
     * @return array<string, ActionForm>
     */
    public function formsOf(array $keys): array
    {
        $actions = array_intersect_key($this->all(), array_flip($keys));
        $configured = array_filter($actions, static fn (Action $action): bool => $action instanceof ConfiguresAction);

        return array_map(ActionForm::of(...), $configured);
    }

    /**
     * The class of each action, by its key.
     *
     * @return array<string, JournalClass<Action>>
     */
    private function classes(): array
    {
        return $this->journal->extensions()
            ->implementing(Action::class)
            ->keyedBy(ActionKey::class, 'value', RegistrationConflict::twoClasses(...));
    }
}
