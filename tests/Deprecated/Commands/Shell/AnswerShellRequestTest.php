<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Deprecated\Shell\Commands\AnswerShellRequest\AnswerShellRequestCommand;
use App\Deprecated\Shell\Models\RuleProposal;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Processes\RunsAcmeRequests;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A proposal answers the shell request it was made for again; the request stays where its complete proposal moved it.
 */
#[TestsCommand(AnswerShellRequestCommand::class)]
final class AnswerShellRequestTest extends TestCase
{
    use RefreshHookDatabase;
    use RunsAcmeRequests;

    public function test_the_request_keeps_the_step_its_proposal_moved_it_to(): void
    {
        $this->openAcmeRequest();
        $before = $this->request()->status;
        $proposal = RuleProposal::query()->withoutGlobalScopes()->sole();

        $this->journal->asSystem(new AnswerShellRequestCommand($this->request()->id, $proposal->id));

        $this->assertSame($before, $this->request()->status);
    }
}
