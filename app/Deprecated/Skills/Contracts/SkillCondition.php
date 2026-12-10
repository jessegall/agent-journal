<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Contracts;

use App\Deprecated\Skills\Data\SkillRecipient;
use App\Deprecated\Skills\Dtos\ConditionResult;

/**
 * Decides whether a skill applies to one context: a match, no match, or unavailable when a fact it needs is missing.
 * Each condition writes itself in the JSON wire format, so code and stored conditions pass one validator.
 *
 * @deprecated
 */
interface SkillCondition
{
    /**
     * Whether the condition holds for the agent and place the context describes.
     */
    public function evaluate(SkillRecipient $recipient): ConditionResult;

    /**
     * The condition in the wire format: type, version and its children, keys or parameters.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array;
}
