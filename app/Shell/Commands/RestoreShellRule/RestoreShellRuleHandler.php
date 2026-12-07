<?php

declare(strict_types=1);

namespace App\Shell\Commands\RestoreShellRule;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Shell\ClassificationRuleResolver;
use App\Shell\Data\ProposalReceipt;
use App\Shell\Dtos\ProposedRule;
use App\Shell\Exceptions\ClassificationRuleRefused;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\Models\ClassificationRule;
use App\Shell\ShellRuleProposalService;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;

/**
 * Proposes the declaration an earlier approved revision was approved from, with its examples, so the owner reviews and
 * approves it again; nothing becomes active here.
 */
final readonly class RestoreShellRuleHandler implements CommandHandler
{
    /**
     * @param  ClassificationRuleResolver<ClassificationRule>  $rule
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('classificationRuleId'), Lock, Load('project')]
        private ClassificationRuleResolver $rule,

        // ----------[ Dependencies ]----------

        private ShellRuleProposalService $proposals,

    ) {}

    /**
     * @throws ClassificationRuleRefused
     * @throws RuleProposalRefused
     */
    public function handle(RestoreShellRuleCommand $command): ProposalReceipt
    {
        $rule = $this->rule->resolve();

        self::assertCurrent($rule, $command);

        $proposed = $this->proposalForRevision($rule, $command->fromRevision);

        $owner = $command->actor();

        $proposal = $this->proposals->open($rule->project, $owner, $command->requestId, $proposed);

        return ProposalReceipt::of(
            $proposal,
            $proposed,
        );
    }

    private function proposalForRevision(ClassificationRule $rule, int $revision): ProposedRule
    {
        $restoredRevision = $rule->revisionNumbered($revision)->firstOrFail();
        $restoredRevision->assertHasProposalRevision();
        $declaration = $restoredRevision->proposalRevision;
        $evidence = "Restore of approved revision {$restoredRevision->revision}: {$declaration->evidence}";

        return new ProposedRule($declaration->payload, $evidence, $declaration->examples->items());
    }

    /**
     * Refuses a restore asked from a revision the rule no longer has active.
     *
     * @throws ClassificationRuleRefused
     */
    private static function assertCurrent(ClassificationRule $rule, RestoreShellRuleCommand $command): void
    {
        $activeRevision = $rule->active_revision;
        $expectedRevision = $command->expectedRevision;

        if (self::hasChangedRevision($activeRevision, $expectedRevision)) {
            throw ClassificationRuleRefused::stale($rule->rule_id, $expectedRevision, $activeRevision);
        }
    }

    private static function hasChangedRevision(int $activeRevision, int $expectedRevision): bool
    {
        return $activeRevision !== $expectedRevision;
    }
}
