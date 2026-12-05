<?php

declare(strict_types=1);

namespace App\Shell\Commands\RestoreShellRule;

use App\Bus\Contracts\CommandHandler;
use App\Shell\Data\ProposalReceipt;
use App\Shell\Dtos\ProposedRule;
use App\Shell\Exceptions\ClassificationRuleRefused;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\Models\ClassificationRule;
use App\Shell\Models\RuleProposalRevision;
use App\Shell\Models\RuleRevision;
use App\Shell\RuleProposals;

/**
 * Proposes the declaration an earlier approved revision was approved from, with its examples, so the owner reviews and
 * approves it again; nothing becomes active here.
 */
final readonly class RestoreShellRuleHandler implements CommandHandler
{
    public function __construct(private RuleProposals $proposals) {}

    /**
     * @throws ClassificationRuleRefused
     * @throws RuleProposalRefused
     */
    public function handle(RestoreShellRuleCommand $command): ProposalReceipt
    {
        $rule = ClassificationRule::query()
            ->withProject()
            ->whereKey($command->classificationRuleId)
            ->lockForUpdate()
            ->sole();

        if ($rule->active_revision !== $command->expectedRevision) {
            throw ClassificationRuleRefused::stale($rule->rule_id, $command->expectedRevision, $rule->active_revision);
        }

        $proposed = $this->proposalForRevision($rule, $command->fromRevision);
        $owner = $command->dispatchedBy();

        $proposal = $this->proposals->open($rule->project, $owner, $command->requestId, $proposed, null);

        return ProposalReceipt::of(
            $proposal,
            $proposed,
        );
    }

    private function proposalForRevision(ClassificationRule $rule, int $revision): ProposedRule
    {
        $earlier = RuleRevision::query()
            ->inProject($rule->project_id)
            ->ofRule($rule->scope, $rule->rule_id)
            ->withRevision($revision)
            ->sole();

        $declaration = RuleProposalRevision::query()->whereKey($earlier->rule_proposal_revision_id)->sole();
        $evidence = "Restore of approved revision {$earlier->revision}: {$declaration->evidence}";

        return new ProposedRule($declaration->payload, $evidence, $declaration->examples->items());
    }
}
