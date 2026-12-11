<?php

declare(strict_types=1);

namespace Domain\Rules\Http;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFormData;
use App\Http\Data\RecordReaderData;
use Domain\Rules\Commands\DeleteRule\DeleteRuleCommand;
use Domain\Rules\Commands\UpdateRule\UpdateRuleCommand;
use Domain\Rules\Enums\RuleStatus;

/**
 * An action of a rule's reader: Approve or Deny a proposed rule, or Remove a rule.
 */
enum RuleAction: string
{
    case Approve = 'approve';
    case Deny = 'deny';
    case Remove = 'remove';

    /**
     * The actions a rule in this status offers, the leading one first.
     *
     * @return list<self>
     */
    public static function offeredFor(RuleStatus $status): array
    {
        return match ($status) {
            RuleStatus::Proposed => [
                self::Approve,
                self::Deny,
            ],
            RuleStatus::Active, RuleStatus::Refused => [self::Remove],
        };
    }

    /**
     * The reader with this action on it, opening its form for the rule.
     */
    public function addTo(RecordReaderData $reader, string $ruleId, int $number): RecordReaderData
    {
        $title = "{$this->label()} rule {$number}";
        $form = CreationFormData::of("rules.{$this->value}", $title, [], $this->label(), $this->url($ruleId, $number));

        return match ($this) {
            self::Approve => $reader->withPrimaryFormAction($this->label(), $form),
            self::Deny, self::Remove => $reader->withSecondaryFormAction($this->label(), $form),
        };
    }

    /**
     * The action's word on its button.
     */
    public function label(): string
    {
        return match ($this) {
            self::Approve => 'Approve',
            self::Deny => 'Deny',
            self::Remove => 'Remove',
        };
    }

    /**
     * Where the action's form posts: the rule's status, or its removal.
     */
    private function url(string $ruleId, int $number): string
    {
        return match ($this) {
            self::Approve => ReaderActionAddress::of(UpdateRuleCommand::class, $ruleId, ['status' => RuleStatus::Active]),
            self::Deny => ReaderActionAddress::of(UpdateRuleCommand::class, $ruleId, ['status' => RuleStatus::Refused]),
            self::Remove => ReaderActionAddress::of(DeleteRuleCommand::class, $ruleId, [
                'after' => route('rules.index', absolute: false),
                'notice' => "Rule {$number} removed.",
            ]),
        };
    }
}
