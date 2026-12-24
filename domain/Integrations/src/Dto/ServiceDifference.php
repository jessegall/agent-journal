<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Domain\Integrations\Data\IntegrationActionData;
use Domain\Integrations\Enums\ActionChange;

/**
 * What the actions of an integration are in one version beside those in the version before.
 */
final class ServiceDifference extends JournalDto
{
    /**
     * The order the changes are shown in.
     */
    private const array SHOWN = [ActionChange::Changed, ActionChange::New, ActionChange::Removed];

    /**
     * @param  list<ActionDifference>  $actions
     */
    public function __construct(public readonly array $actions) {}

    /**
     * Every action of both versions with what became of it.
     *
     * @param  list<IntegrationActionData>  $before
     * @param  list<IntegrationActionData>  $after
     * @return self
     */
    public static function between(array $before, array $after): self
    {
        $previous = array_column($before, null, 'key');
        $current = array_column($after, null, 'key');
        $actions = [];

        foreach ($after as $action) {
            $actions[] = ActionDifference::between($action, Option::fromArraysValue($previous, $action->key));
        }

        foreach (array_diff_key($previous, $current) as $removed) {
            $actions[] = new ActionDifference(ActionChange::Removed, $removed);
        }

        return new self($actions);
    }

    /**
     * The actions that are not what they were: the changed ones, the new ones and the removed ones.
     *
     * @return list<ActionDifference>
     */
    public function changes(): array
    {
        return array_merge(...array_map($this->ofChange(...), self::SHOWN));
    }

    /**
     * The actions with the change.
     *
     * @param  ActionChange  $change
     * @return list<ActionDifference>
     */
    public function ofChange(ActionChange $change): array
    {
        return array_values(array_filter(
            $this->actions,
            static fn (ActionDifference $action): bool => $action->change->is($change),
        ));
    }

    /**
     * How many actions changed, are new and are removed, without a change that none has.
     *
     * @return list<string>
     */
    public function facts(): array
    {
        $facts = [];

        foreach (self::SHOWN as $change) {
            $count = count($this->ofChange($change));

            if ($count > 0) {
                $facts[] = $change->countLabel($count);
            }
        }

        return $facts;
    }
}
