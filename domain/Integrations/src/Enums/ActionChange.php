<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What another version of an integration does with one of its actions.
 */
enum ActionChange: string
{
    use ComparesSelf;

    case Changed = 'changed';
    case New = 'new';
    case Removed = 'removed';
    case Unchanged = 'unchanged';

    /**
     * The change as a user reads it beside the action.
     */
    public function label(): string
    {
        return __("integrations.action_change.{$this->value}");
    }

    /**
     * How many actions have the change, such as 2 changed.
     */
    public function countLabel(int $count): string
    {
        return __("integrations.action_change.count_{$this->value}", ['count' => $count]);
    }
}
