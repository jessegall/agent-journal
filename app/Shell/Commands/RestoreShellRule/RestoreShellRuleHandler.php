<?php

declare(strict_types=1);

namespace App\Shell\Commands\RestoreShellRule;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Shell\ClassificationRuleResolver;
use App\Resolvers\Shell\RuleProposalResolver;
use App\Shell\Commands\OpenRuleProposal\OpenRuleProposalCommand;
use App\Shell\Data\ProposalReceipt;
use App\Shell\Dtos\ProposedRule;
use App\Shell\Exceptions\ClassificationRuleRefused;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\Models\ClassificationRule;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Generator;

/**
 * Proposes the declaration an earlier approved revision was approved from, with its examples, so the owner reviews and
 * approves it again; nothing becomes active here.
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

        #[Bind('classificationRuleId'), Lock, Load('project')]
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
        $rule = $this->rule->resolve();

        self::assertCurrent($rule, $command);

        $proposed = $this->proposalForRevision($rule, $command->fromRevision);

        $owner = $command->actor();

        $open = new OpenRuleProposalCommand($rule->project_id, $command->requestId, $owner, $proposed);

        $opened = yield from $this->childResult($open);

        $proposal = RuleProposalResolver::one($opened->id)->resolve();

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
