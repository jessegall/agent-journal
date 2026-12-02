<?php

declare(strict_types=1);

namespace App\Shell\Commands\ApproveRuleBundle;

use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Events\BundleActivated;
use App\Projects\SelectedProject;
use App\Shell\CommandRuleRegistry;
use App\Shell\Data\RuleBundle;
use App\Shell\Exceptions\ApprovalRefused;
use App\Shell\Models\ModuleRuleBundle;
use Generator;

/**
 * Records the owner's activation of a module bundle that is installed now with the digest they reviewed; a bundle that
 * changed since, or is no longer installed, is refused.
 */
final readonly class ApproveRuleBundleHandler implements CommandHandler
{
    public function __construct(
        private CommandRuleRegistry $rules,
        private SelectedProject $projects,
    ) {}

    /**
     * @return Generator<int, AfterCommit, null, string>
     *
     * @throws ApprovalRefused
     */
    public function handle(ApproveRuleBundleCommand $command): Generator
    {
        $bundles = array_filter(
            $this->rules->bundles(),
            fn (RuleBundle $bundle) => $bundle->module === $command->module
                && $bundle->version === $command->version
                && $bundle->digest() === $command->digest,
        );

        $installed = array_values($bundles);

        if ($installed === []) {
            throw ApprovalRefused::bundleChanged($command->module);
        }

        $owner = $command->dispatchedBy();
        $approval = ModuleRuleBundle::create($this->projects->find(), $installed[0], $owner);

        yield new AfterCommit(BundleActivated::forApproval($approval));

        return $approval->getKey();
    }
}
