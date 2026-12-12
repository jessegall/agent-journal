<?php

declare(strict_types=1);

namespace Domain\Rules\Data;

use App\Http\Data\RecordActionsData;
use Domain\Rules\Commands\DeleteRule\DeleteRuleCommand;
use Domain\Rules\Http\RuleAction;
use Domain\Rules\Models\Rule;

/**
 * A rule's actions in its list item's menu and on its reader, built from the model.
 */
final class RuleActionsData extends RecordActionsData
{
    private const string DELETE_QUESTION = 'Delete this rule?';

    private const string DELETED = 'Rule deleted.';

    /**
     * The steps the rule's status allows, then deleting it.
     */
    public static function fromRule(Rule $rule): RecordActionsData
    {
        return self::offered(RuleAction::offeredFor($rule->status), $rule->id)
            ->withDelete(DeleteRuleCommand::class, $rule->id, self::DELETE_QUESTION, self::DELETED);
    }
}
