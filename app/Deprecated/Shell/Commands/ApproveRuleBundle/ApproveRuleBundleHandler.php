<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ApproveRuleBundle;

use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Bus\Results\AfterCommit;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use App\Deprecated\Shell\Dtos\RuleBundle;
use App\Deprecated\Shell\Events\BundleActivated;
use App\Deprecated\Shell\Exceptions\ApprovalRefused;
use App\Deprecated\Shell\Models\ModuleRuleBundle;
use App\Deprecated\Shell\ShellRuleRegistry;
use Generator;
use App\Deprecated\Shell\Commands\ApproveRuleBundle\ApproveRuleBundleCommand;

/**
 * Records the owner's activation of a module bundle that is installed now with the digest they reviewed; a bundle that
 * changed since, or is no longer installed, is refused.
 *
 * @deprecated
 */
final readonly class ApproveRuleBundleHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  ProjectResolver<Project>  $project
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private ProjectResolver $project,

        // ----------[ Dependencies ]----------

        private ShellRuleRegistry $rules,

    ) {}

    /**
     * @return Generator<int, AfterCommit, null, ModuleRuleBundle>
     *
     * @throws ApprovalRefused
     */
    public function handle(ApproveRuleBundleCommand $command): Generator
    {
        $bundle = $this->installedBundle($command);

        $project = $this->project->selectedBy($command->projectSelectionKey)->resolve();

        $existing = $project->approvalOf($bundle);
        $approval = $existing->getOrCall(fn (): ModuleRuleBundle => $project->createModuleRuleBundle($bundle, $command->actor()));

        yield $this->afterCommit(BundleActivated::forApproval($approval));

        return $approval;
    }

    /**
     * The installed bundle the owner reviewed: the same module, version and digest.
     *
     * @throws ApprovalRefused when the bundle changed since the owner reviewed it
     */
    private function installedBundle(ApproveRuleBundleCommand $command): RuleBundle
    {
        $module = $command->module;

        $bundles = array_filter(
            $this->rules->bundles(),
            fn (RuleBundle $bundle) => $bundle->module === $module
                && $bundle->version === $command->version
                && $bundle->digest() === $command->digest,
        );

        $installed = array_values($bundles);

        if (! $this->hasInstalled($installed)) {
            throw ApprovalRefused::bundleChanged($module);
        }

        return $installed[0];
    }

    /** @phpstan-assert-if-true !array{} $installed */
    private function hasInstalled(mixed $installed): bool
    {
        return $installed !== [];
    }
}
