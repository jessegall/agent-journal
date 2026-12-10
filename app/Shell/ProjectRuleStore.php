<?php

declare(strict_types=1);

namespace App\Shell;

use App\Access\Exceptions\ClassificationUnavailable;
use App\Actors\Contracts\AgentTextRenderer;
use App\Shell\Concerns\ResolvesProjectRules;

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
