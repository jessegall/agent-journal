<?php

declare(strict_types=1);

namespace Tests\Commands\Shell;

use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Commands\ProveReader\ProveReaderCommand;
use App\Shell\Commands\RecordRuleApproval\RecordRuleApprovalCommand;
use App\Shell\Data\ReaderApproval;
use App\Shell\Dtos\OwnerApproval;
use App\Shell\Enums\ClassificationStatus;
use App\Shell\Enums\ProposalStatus;
use App\Shell\Events\RuleActivated;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\Models\RuleProposal;
use Illuminate\Support\Facades\Event;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Processes\RunsAcmeRequests;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestId;
use Tests\TestCase;

/**
 * An approval of a proposal's current revision makes it the rule in force, approved by whoever runs it, and notifies
 * of it once the change commits; an approval of a revision that is no longer current is refused.
 */
#[TestsCommand(RecordRuleApprovalCommand::class)]
final class RecordRuleApprovalTest extends TestCase
{
    use RefreshHookDatabase;
    use RunsAcmeRequests;

    protected function setUp(): void
    {
        parent::setUp();

        $this->openAcmeRequest();
    }

    public function test_the_approved_revision_is_in_force_and_names_its_approver(): void
    {
        Event::fake([RuleActivated::class]);
        $approval = $this->provenApproval(1);

        $this->journal->actAsUserId(TestId::of(7))->runUnkeyed(
            new RecordRuleApprovalCommand($this->proposal()->id, $approval),
        );

        $proposal = $this->proposal();
        $rule = $proposal->project->classificationRules->sole();
        $this->assertSame(ClassificationStatus::Active, $rule->status);
        $this->assertSame(TestId::of(7), $rule->activeRevision?->approver_id);
        $this->assertSame(ProposalStatus::Approved, $proposal->status);
        Event::assertDispatched(RuleActivated::class);
    }

    public function test_an_approval_of_a_revision_that_is_not_current_is_refused(): void
    {
        $approval = $this->provenApproval(2);

        $this->assertThrows(
            fn () => $this->journal->actAsUserId(TestId::of(7))->runUnkeyed(
                new RecordRuleApprovalCommand($this->proposal()->id, $approval),
            ),
            RuleProposalRefused::class,
        );
        $this->assertTrue($this->proposal()->project->classificationRules->isEmpty());
    }

    private function provenApproval(int $expectedRevision): OwnerApproval
    {
        $passed = $this->sample(0, self::PASSED_OUTPUT, isRead: true);
        $results = $this->sample(1, self::RESULTS_OUTPUT, isRead: true);
        $reader = $this->reader();
        $prove = new ProveReaderCommand($this->requestId, $reader, [$passed, $results]);
        $proof = $this->journal->runAsStart($this->start, $prove)->get()->id;

        return new OwnerApproval($expectedRevision, 0, [new ReaderApproval($reader, $proof)], 'proven on real samples');
    }

    private function proposal(): RuleProposal
    {
        return ShellRequestResolver::one($this->requestId)->resolve()->ruleProposals->sole();
    }
}
