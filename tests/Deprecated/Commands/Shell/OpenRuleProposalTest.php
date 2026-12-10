<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Shell\Commands\OpenRuleProposal\OpenRuleProposalCommand;
use App\Deprecated\Shell\Dtos\ProposedRule;
use App\Deprecated\Shell\Exceptions\RuleProposalRefused;
use App\Deprecated\Shell\Models\RuleProposal;
use App\Deprecated\Support\Data\RecordIdentity;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TestProjectFactory;
use Tests\Deprecated\TestCase;

/**
 * A new request id opens a proposal with its first revision; the same request id finds it again, and another payload
 * under it is refused.
 */
#[TestsCommand(OpenRuleProposalCommand::class)]
final class OpenRuleProposalTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_request_id_opens_one_proposal_and_another_payload_under_it_is_refused(): void
    {
        $first = $this->open(AcmeDeclaration::proposedVerify());
        $again = $this->open(AcmeDeclaration::proposedVerify());

        $this->journal->actAsAgentId($this->journal->localAgentId('Ada'));
        $proposal = RuleProposal::query()->findOrFail($first->id);
        $this->assertSame($first->id, $again->id);
        $this->assertSame(1, $proposal->current_revision);
        $this->assertSame(1, $proposal->revisions()->count());

        $other = new ProposedRule(AcmeDeclaration::verify(), '', []);
        $this->assertThrows(fn () => $this->open($other), RuleProposalRefused::class);
    }

    private function open(ProposedRule $proposed): RecordIdentity
    {
        $author = ActorReference::forAgent($this->journal->localAgentId('Ada'));
        $command = new OpenRuleProposalCommand(TestProjectFactory::local()->id, 'request-1', $author, $proposed);

        return $this->journal->asSystem($command)->get();
    }
}
