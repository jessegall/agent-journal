<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ShellRequests\Resolvers;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Processes\Data\BundleListSectionData;
use App\Deprecated\Shell\ActiveRuleSet;
use App\Deprecated\Shell\Concerns\ResolvesProjectRules;
use App\Deprecated\Shell\Dtos\RuleBundle;
use App\Deprecated\Shell\Models\ModuleRuleBundle;
use App\Deprecated\Shell\ShellRuleRegistry;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<BundleListSectionData>
 */
#[Scoped]
final class ShellRequestBundlesDataResolver extends PageDataResolver
{
    use ResolvesProjectRules;

    public function __construct(
        private readonly ShellRuleRegistry $startupRules,
        private readonly ActiveRuleSet $activeRules,
        private readonly AgentTextRenderer $texts,
    ) {}

    protected function resolveValue(): BundleListSectionData
    {
        $activated = $this->approvedRuleBundles();

        $waiting = array_filter(
            $this->startupRules->bundles(),
            fn (RuleBundle $bundle) => $this->isUnapproved($bundle, $activated),
        );

        return BundleListSectionData::from(['items' => array_values($waiting)]);
    }

    /**
     * @param  list<ModuleRuleBundle>  $activated
     */
    private function isUnapproved(RuleBundle $bundle, array $activated): bool
    {
        return ! array_any($activated, fn (ModuleRuleBundle $item) => $item->approves($bundle));
    }
}
