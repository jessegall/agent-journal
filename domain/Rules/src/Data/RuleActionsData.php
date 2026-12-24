<?php

declare(strict_types=1);

namespace Domain\Rules\Data;

use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\RecordActionsData;
use Domain\Rules\Commands\DeleteRule\DeleteRuleCommand;
use Domain\Rules\Commands\UpdateRule\UpdateRuleCommand;
use Domain\Rules\Http\RuleAction;
use Domain\Rules\Models\Rule;

/**
 * A rule's actions in its list item's menu and on its reader, built from the model.
 */
final class RuleActionsData extends RecordActionsData
{
    /**
     * The steps the rule's status allows, editing its text, then deleting it.
     */
    public static function fromRule(Rule $rule): RecordActionsData
    {
        $address = ReaderActionAddress::of(UpdateRuleCommand::class, $rule->id, [
            'notice' => __('rules.actions.saved'),
        ]);

        $text = CreationFieldData::multiline(
            'text',
            __('rules.actions.text_label'),
            __('rules.actions.text_placeholder'),
            Option::fromValue($rule->text),
        );

        $edit = CreationFormData::of(
            DialogReferenceData::to(UpdateRuleCommand::class),
            __('rules.actions.edit'),
            [$text],
            __('core.frontend.words.save'),
            $address,
        );

        return self::offered(RuleAction::offeredFor($rule->status), $rule->id)
            ->withForm(__('rules.actions.edit'), $edit)
            ->withDelete(
                DeleteRuleCommand::class,
                $rule->id,
                __('rules.actions.delete_question'),
                __('rules.actions.deleted'),
            );
    }
}
