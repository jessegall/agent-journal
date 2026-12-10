<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Shell\Commands\AddRuleProposalRevision\AddRuleProposalRevisionCommand;
use App\Deprecated\Shell\Commands\OpenRuleProposal\OpenRuleProposalCommand;
use App\Deprecated\Shell\Models\RuleProposal;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TestProjectFactory;
use Tests\Deprecated\TestCase;

/**
 * A revision is saved as its own row by its author and the proposal makes it current.
 */
#[TestsCommand(AddRuleProposalRevisionCommand::class)]
final class AddRuleProposalRevisionTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_added_revision_becomes_current(): void
    {
        $author = ActorReference::forAgent($this->journal->localAgentId('Ada'));
        $proposed = AcmeDeclaration::proposedVerify();
        $open = new OpenRuleProposalCommand(TestProjectFactory::local()->id, 'request-1', $author, $proposed);
        $opened = $this->journal->asSystem($open)->get();

        $this->journal->asSystem(new AddRuleProposalRevisionCommand($opened->id, $author, $proposed));

        $this->journal->actAsAgentId($author->id);
        $proposal = RuleProposal::query()->findOrFail($opened->id);
        $this->assertSame(2, $proposal->current_revision);
        $this->assertSame(2, $proposal->revisions()->count());
    }
}
