<?php

declare(strict_types=1);

namespace App\Shell\Commands\RestoreShellRule;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Shell\ClassificationRuleResolver;
use App\Resolvers\Shell\RuleProposalRevisionResolver;
use App\Resolvers\Shell\RuleRevisionResolver;
use App\Shell\Data\ProposalReceipt;
use App\Shell\Dtos\ProposedRule;
use App\Shell\Exceptions\ClassificationRuleRefused;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\Models\ClassificationRule;
use App\Shell\ShellRuleProposalService;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Proposes the declaration an earlier approved revision was approved from, with its examples, so the owner reviews and
 * approves it again; nothing becomes active here.
 */
final readonly class RestoreShellRuleHandler implements CommandHandler
{
    public function __construct(
        private ShellRuleProposalService $proposals,
        #[Resolver]
        private RuleRevisionResolver $ruleRevisionResolver,
        #[Resolver]
        private RuleProposalRevisionResolver $ruleProposalRevisionResolver,
        #[Resolver]
        private ClassificationRuleResolver $classificationRuleResolver,
    ) {}

    /**
     * @throws ClassificationRuleRefused
     * @throws RuleProposalRefused
     */
    public function handle(RestoreShellRuleCommand $command): ProposalReceipt
    {
        $ruleWithProject = $this->classificationRuleResolver->withProjectById($command->classificationRuleId);
        $rule = $ruleWithProject->locked()->one()->resolve();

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
        $earlier = $this->ruleRevisionResolver->numberedForRule($rule, $revision)->one()->resolve();
        $declaration = $this->ruleProposalRevisionResolver->oneById($earlier->rule_proposal_revision_id)->resolve();
        $evidence = "Restore of approved revision {$earlier->revision}: {$declaration->evidence}";

        return new ProposedRule($declaration->payload, $evidence, $declaration->examples->items());
    }
}
