<?php

declare(strict_types=1);

namespace App\Deprecated\Shell;

use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Enums\ScopeType;
use App\Deprecated\Shell\Exceptions\RuleProposalRefused;
use App\Deprecated\Shell\ShellRuleRegistry;

/**
 * What every proposed rule must hold before it is stored: it is a project rule, and a command known as a test, check
 * or build keeps its contract, so a new label never skips its reader (story 180).
 *
 * @deprecated
 */
final readonly class ProposalValidator
{
    public function __construct(private ShellRuleRegistry $rules) {}

    /**
     * @param  bool  $isHeldForReader  whether the request the rule answers already holds the command for its reader
     *
     * @throws RuleProposalRefused
     */
    public function assertCanBeProposed(ShellRule $rule, bool $isHeldForReader): void
    {
        if ($rule->scope->type !== ScopeType::Project) {
            throw RuleProposalRefused::outsideProject($rule->id);
        }

        if ($this->requiresContract($rule, $isHeldForReader)) {
            throw RuleProposalRefused::validateRenamed($rule->operation());
        }
    }

    private function requiresContract(ShellRule $rule, bool $isHeldForReader): bool
    {
        return ! $rule->hasContract() && ($isHeldForReader || $this->rules->coversAsInspection($rule));
    }
}
