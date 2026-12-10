<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\RestoreShellRule;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Shell\ClassificationRuleResolver;
use App\Deprecated\Resolvers\Shell\RuleProposalResolver;
use App\Deprecated\Shell\Commands\OpenRuleProposal\OpenRuleProposalCommand;
use App\Deprecated\Shell\Data\ProposalReceipt;
use App\Deprecated\Shell\Dtos\ProposedRule;
use App\Deprecated\Shell\Exceptions\ClassificationRuleRefused;
use App\Deprecated\Shell\Exceptions\RuleProposalRefused;
use App\Deprecated\Shell\Models\ClassificationRule;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use App\Deprecated\Shell\Commands\RestoreShellRule\RestoreShellRuleCommand;

/**
 * Proposes the declaration an earlier approved revision was approved from, with its examples, so the owner reviews and
 * approves it again; nothing becomes active here.
 *
 * @deprecated
 */
#[Atomic]
final readonly class RestoreShellRuleHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  ClassificationRuleResolver<ClassificationRule>  $rule
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('project')]
        private ClassificationRuleResolver $rule,

    ) {}

    /**
     * @return Generator<int, OpenRuleProposalCommand, mixed, ProposalReceipt>
     *
     * @throws ClassificationRuleRefused
     * @throws RuleProposalRefused
     */
    public function handle(RestoreShellRuleCommand $command): Generator
    {
        $rule = $this->rule->byId($command->classificationRuleId)->resolve();

        $this->assertCurrent($rule, $command);

        $proposed = ProposedRule::proposalForRevision($rule, $command->fromRevision);

        $owner = $command->actor();

        $open = new OpenRuleProposalCommand($rule->project_id, $command->requestId, $owner, $proposed);

        $opened = yield from $this->childResult($open);

        $proposal = RuleProposalResolver::one($opened->id)->resolve();

        return ProposalReceipt::of(
            $proposal,
            $proposed,
        );
    }

    /**
     * Refuses a restore asked from a revision the rule no longer has active.
     *
     * @throws ClassificationRuleRefused
     */
    private function assertCurrent(ClassificationRule $rule, RestoreShellRuleCommand $command): void
    {
        $activeRevision = $rule->active_revision;
        $expectedRevision = $command->expectedRevision;

        if ($this->hasChangedRevision($activeRevision, $expectedRevision)) {
            throw ClassificationRuleRefused::stale($rule->rule_id, $expectedRevision, $activeRevision);
        }
    }

    private function hasChangedRevision(int $activeRevision, int $expectedRevision): bool
    {
        return $activeRevision !== $expectedRevision;
    }
}
