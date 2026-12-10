<?php

declare(strict_types=1);

namespace App\Bus\Contracts;

use App\Processes\Dtos\ExecutionContext;
use App\Processes\Dtos\ShellTree;
use App\Shell\Data\ShellRule;
use App\Shell\Dtos\Classification;
use App\Shell\Exceptions\ShellRuleConflict;

/**
 * Classifies every executable part of a shell tree by the declared behaviour of its program. It executes nothing; what it cannot place it reports as unresolved facts.
 *
 * @deprecated
 */
interface CommandClassifier
{
    /**
     * What the parsed shell line does in the context: which programs it runs and what they may change.
     */
    public function classify(ShellTree $tree, ExecutionContext $context): Classification;

    /**
     * The same classifier that also knows a proposed rule, as an owner-approved evidence sample is classified.
     *
     * @throws ShellRuleConflict when the proposed rule overlaps an active one
     */
    public function withCandidate(ShellRule $rule): self;
}
