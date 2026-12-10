<?php

declare(strict_types=1);

namespace App\Deprecated\Shell;

use App\Deprecated\Access\Exceptions\ClassificationUnavailable;
use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Dtos\RuleBundle;
use App\Deprecated\Shell\Exceptions\ShellRuleConflict;
use App\Deprecated\Shell\ShellRuleRegistry;

/**
 * The rules one request classifies with, made from what it is handed: Core's built-ins, the module bundles the project
 * owner activated, and the project's active approved rules, exact replacements included.
 *
 * @deprecated
 */
final readonly class ActiveRuleSet
{
    public function __construct(private ShellRuleRegistry $startup, private AgentTextRenderer $texts) {}

    /**
     * @param  list<ShellRule>  $projectRules
     * @param  list<RuleBundle>  $approvedBundles
     *
     * @throws ClassificationUnavailable when the rules conflict
     */
    public function registry(array $projectRules, array $approvedBundles): ShellRuleRegistry
    {
        try {
            return $this->startup->withApprovedBundles(...$approvedBundles)->withRules(...$projectRules);
        } catch (ShellRuleConflict $conflict) {
            throw ClassificationUnavailable::conflicting($conflict, $this->texts);
        }
    }
}
