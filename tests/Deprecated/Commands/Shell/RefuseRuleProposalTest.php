<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Deprecated\Shell\Commands\RefuseRuleProposal\RefuseRuleProposalCommand;
use App\Deprecated\Shell\Enums\ProposalStatus;
use App\Deprecated\Shell\Enums\RequestStatus;
use App\Deprecated\Shell\Events\ProposedRuleRefused;
use App\Deprecated\Shell\Models\ClassificationRule;
use App\Deprecated\Shell\Models\RuleProposal;
use Illuminate\Support\Facades\Event;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Processes\RunsAcmeRequests;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\TestCase;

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

        $this->journal->actAsUserId(TestId::of(7))->runUnkeyed(new RefuseRuleProposalCommand($this->proposalId(), 'effects are wider than read'));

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
        return RuleProposal::query()->where('shell_request_id', $this->requestId)->sole()->id;
    }
}
