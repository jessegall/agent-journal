<?php

declare(strict_types=1);

namespace App\Http\Pages\ShellRequests\Resolvers;

use App\Http\Pages\Resolver;
use App\Processes\Data\BundleListSectionData;
use App\Shell\Dtos\RuleBundle;
use App\Shell\Models\ModuleRuleBundle;
use App\Shell\ProjectRules;
use App\Shell\ShellRuleRegistry;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends Resolver<BundleListSectionData>
 */
#[Scoped]
final class ShellRequestBundlesResolver extends Resolver
{
    public function __construct(
        private readonly ShellRuleRegistry $registry,
        private readonly ProjectRules $approved,
    ) {}

    protected function resolveValue(): BundleListSectionData
    {
        $activated = $this->approved->approvedBundles();

        $waiting = array_filter(
            $this->registry->bundles(),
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
