<?php

declare(strict_types=1);

namespace Tests\Commands\CommandRules;

use App\CommandRules\Commands\RefuseRuleProposal\RefuseRuleProposalCommand;
use App\CommandRules\Enums\ProposalStatus;
use App\CommandRules\Enums\RequestStatus;
use App\CommandRules\Models\ClassificationRule;
use App\CommandRules\Models\RuleProposal;
use App\Processes\Events\ProposedRuleRefused;
use Illuminate\Support\Facades\Event;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Processes\RunsAcmeRequests;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestIds;
use Tests\TestCase;

/**
 * The owner refuses a proposal, which leaves the request refused and notifies its author.
 */
#[TestsCommand(RefuseRuleProposalCommand::class)]
final class RefuseRuleProposalTest extends TestCase
{
    use RefreshHookDatabase;
    use RunsAcmeRequests;

    protected function setUp(): void
    {
        parent::setUp();

        $this->openAcmeRequest();
    }

    public function test_a_rejection_leaves_the_request_refused_and_notifies_the_author(): void
    {
        Event::fake([ProposedRuleRefused::class]);

        $this->journal->actAsUserId(TestIds::of(7))->runUnkeyed(new RefuseRuleProposalCommand($this->proposalId(), 'effects are wider than read'));

        $this->assertSame(RequestStatus::Refused, $this->request()->status);
        $this->assertSame(ProposalStatus::Refused, RuleProposal::query()->sole()->status);
        Event::assertDispatched(
            ProposedRuleRefused::class,
            fn (ProposedRuleRefused $refused) => $refused->reason === 'effects are wider than read',
        );
        $this->assertSame(0, ClassificationRule::query()->count());
    }

    private function proposalId(): string
    {
        return RuleProposal::query()->where('command_request_id', $this->requestId)->sole()->id;
    }
}
