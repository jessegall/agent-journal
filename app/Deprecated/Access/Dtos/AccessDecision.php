<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Dtos;

use App\Deprecated\Access\Enums\AccessRuleType;
use App\Agents\Dtos\AgentText;
use Spatie\LaravelData\Dto;

/**
 * What an access policy decided about one operation: allowed or refused, by which rule and why.
 *
 * @deprecated
 */
final class AccessDecision extends Dto
{
    private function __construct(
        public readonly bool $isAllowed,
        public readonly AccessRuleType $rule,
        public readonly AgentText $reason,
    ) {}

    public static function allowed(AccessRuleType $rule, AgentText $reason): self
    {
        return new self(true, $rule, $reason);
    }

    public static function refused(AccessRuleType $rule, AgentText $reason): self
    {
        return new self(false, $rule, $reason);
    }
}
