<?php

declare(strict_types=1);

namespace App\Deprecated\Shell;

use App\Deprecated\Access\Exceptions\ClassificationUnavailable;
use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Deprecated\Shell\Concerns\ResolvesProjectRules;
use App\Deprecated\Shell\ShellRuleRegistry;
use App\Deprecated\Shell\ActiveRuleSet;

/**
 * The selected project's rules for what runs outside a handler: the classifier's registry and the page that lists the
 * approved bundles.
 *
 * @deprecated
 */
final readonly class ProjectRuleStore
{
    use ResolvesProjectRules;

    public function __construct(
        private ShellRuleRegistry $startupRules,
        private ActiveRuleSet $activeRules,
        private AgentTextRenderer $texts,
    ) {}

    /**
     * @throws ClassificationUnavailable
     */
    public function registry(): ShellRuleRegistry
    {
        return $this->projectRuleRegistry();
    }
}
