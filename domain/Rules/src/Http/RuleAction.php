<?php

declare(strict_types=1);

namespace Domain\Rules\Http;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use App\Http\Pages\Contracts\RecordAction;
use Domain\Rules\Commands\UpdateRule\UpdateRuleCommand;
use Domain\Rules\Enums\RuleStatus;
use Override;

/**
 * An action of a rule's reader: Approve or Deny a proposed rule, or Remove a rule.
 */
enum RuleAction: string implements RecordAction
{
    use ComparesSelf;
    case Approve = 'approve';
    case Deny = 'deny';

    /**
     * The actions a rule in this status offers, the leading one first.
     *
     * @param  RuleStatus  $status
     * @return list<self>
     */
    public static function offeredFor(RuleStatus $status): array
    {
        return match ($status) {
            RuleStatus::Proposed => [
                self::Approve,
                self::Deny,
            ],
            RuleStatus::Active, RuleStatus::Refused => [],
        };
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(RecordActionsData $actions, string $recordId): RecordActionsData
    {
        $values = ['status' => $this->status()];
        $action = PageActionData::ofCommand($this->label(), UpdateRuleCommand::class, $recordId, $values);

        return match ($this) {
            self::Approve => $actions->withPrimaryAction($action),
            self::Deny => $actions->withPrimaryAction($action->withConfirm(__('rules.action.deny_question'))),
        };
    }

    /**
     * The action's word on its button.
     */
    public function label(): string
    {
        return match ($this) {
            self::Approve => __('rules.action.label.approve'),
            self::Deny => __('rules.action.label.deny'),
        };
    }

    /**
     * The status the action moves the rule to.
     */
    private function status(): RuleStatus
    {
        return match ($this) {
            self::Approve => RuleStatus::Active,
            self::Deny => RuleStatus::Refused,
        };
    }
}
