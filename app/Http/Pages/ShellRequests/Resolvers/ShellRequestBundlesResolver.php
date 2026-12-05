<?php

declare(strict_types=1);

namespace App\Http\Pages\ShellRequests\Resolvers;

use App\Http\Pages\Resolver;
use App\Processes\Data\BundleListPartData;
use App\Shell\Dtos\RuleBundle;
use App\Shell\Models\ModuleRuleBundle;
use App\Shell\ProjectRules;
use App\Shell\ShellRuleRegistry;

/**
 * @extends Resolver<BundleListPartData>
 */
final class ShellRequestBundlesResolver extends Resolver
{
    public function __construct(
        private readonly ShellRuleRegistry $registry,
        private readonly ProjectRules $approved,
    ) {}

    public function resolve(): BundleListPartData
    {
        $activated = $this->approved->approvedBundles();

        $waiting = array_filter(
            $this->registry->bundles(),
            fn (RuleBundle $bundle) => $this->isUnapproved($bundle, $activated),
        );

        return BundleListPartData::from(['bundles' => array_values($waiting)]);
    }

    /**
     * @param  list<ModuleRuleBundle>  $activated
     */
    private function isUnapproved(RuleBundle $bundle, array $activated): bool
    {
        return ! array_any($activated, fn (ModuleRuleBundle $row) => $row->approves($bundle));
    }
}
