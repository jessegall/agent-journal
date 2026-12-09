<?php

declare(strict_types=1);

namespace App\Http\Pages\ShellRequests\Resolvers;

use App\Actors\Contracts\AgentTextRenderer;
use App\Http\Pages\PageDataResolver;
use App\Processes\Data\BundleListSectionData;
use App\Shell\ActiveRuleSet;
use App\Shell\Concerns\ResolvesProjectRules;
use App\Shell\Dtos\RuleBundle;
use App\Shell\Models\ModuleRuleBundle;
use App\Shell\ShellRuleRegistry;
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
