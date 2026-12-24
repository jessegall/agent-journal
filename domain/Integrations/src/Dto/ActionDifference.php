<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Data\IntegrationActionData;
use Domain\Integrations\Enums\ActionChange;

/**
 * One action of an integration beside what it was in the version before.
 */
final class ActionDifference extends JournalDto
{
    /**
     * @param  ActionChange  $change
     * @param  IntegrationActionData  $action  the newest there is of it
     * @param  Option<IntegrationActionData>  $previous  none for a new action and for a removed one
     */
    public function __construct(
        public readonly ActionChange $change,
        public readonly IntegrationActionData $action,
        public readonly Option $previous = new None(),
    ) {}

    /**
     * The action beside the one with its key in the version before.
     *
     * @param  IntegrationActionData  $action
     * @param  Option<IntegrationActionData>  $previous
     * @return self
     */
    public static function between(IntegrationActionData $action, Option $previous): self
    {
        $change = $previous
            ->map(static fn (IntegrationActionData $before): ActionChange => self::changeOf($before, $action))
            ->getOrElse(ActionChange::New);

        return new self($change, $action, $previous);
    }

    /**
     * Whether an action with the same key reads the same to a user.
     */
    private static function changeOf(IntegrationActionData $before, IntegrationActionData $action): ActionChange
    {
        if ($action->readsAs($before)) {
            return ActionChange::Unchanged;
        }

        return ActionChange::Changed;
    }
}
