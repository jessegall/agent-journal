<?php

declare(strict_types=1);

namespace Domain\Rules\Http;

use App\Http\Data\CreationFormData;
use App\Http\Data\RecordReaderData;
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
            RuleStatus::Proposed => [self::Approve, self::Deny],
            RuleStatus::Active, RuleStatus::Refused => [self::Remove],
        };
    }

    /**
     * The reader with this action on it, opening its form for the rule.
     */
    public function addTo(RecordReaderData $reader, string $ruleId, int $number): RecordReaderData
    {
        $title = "{$this->label()} rule {$number}";
        $form = CreationFormData::of("rules.{$this->value}", $title, [], $this->label(), $this->url($ruleId));

        return match ($this) {
            self::Approve => $reader->withPrimaryForm($this->label(), $form),
            self::Deny, self::Remove => $reader->withSecondaryForm($this->label(), $form),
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
    private function url(string $ruleId): string
    {
        return match ($this) {
            self::Approve => route('rules.status', ['rule' => $ruleId, 'status' => RuleStatus::Active]),
            self::Deny => route('rules.status', ['rule' => $ruleId, 'status' => RuleStatus::Refused]),
            self::Remove => route('rules.remove', $ruleId),
        };
    }
}
