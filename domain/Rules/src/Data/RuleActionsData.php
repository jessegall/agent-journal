<?php

declare(strict_types=1);

namespace Domain\Rules\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Rules\Commands\DeleteRule\DeleteRuleCommand;
use Domain\Rules\Models\Rule;

/**
 * A rule's actions, in its list item's menu, built from the model.
 */
final class RuleActionsData extends RecordActionsData
{
    private const string DELETE_LABEL = 'Delete';

    private const string DELETE_QUESTION = 'Delete this rule?';

    private const string DELETED = 'Rule deleted.';

    /**
     * Deleting the rule, once it is confirmed.
     */
    public static function fromRule(Rule $rule): self
    {
        $delete = PageActionData::deleteThrough(
            self::DELETE_LABEL,
            DeleteRuleCommand::class,
            $rule->id,
            self::DELETE_QUESTION,
            self::DELETED,
        );

        return self::of([$delete]);
    }
}
