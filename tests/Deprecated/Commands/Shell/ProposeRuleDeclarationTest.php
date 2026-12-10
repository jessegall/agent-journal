<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Deprecated\Shell\Commands\ProposeRuleDeclaration\ProposeRuleDeclarationCommand;
use App\Deprecated\Shell\Data\RuleExample;
use App\Deprecated\Shell\Declarations\Data\RuleDeclaration;
use App\Deprecated\Shell\Enums\RequestPauseReason;
use App\Deprecated\Shell\Enums\RequestStatus;
use App\Deprecated\Shell\Models\RuleProposal;
use App\Deprecated\Shell\Models\ShellRequest;
use Tests\Fixtures\Agents\TestStart;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * An agent proposes a declaration file through its tool, which moves the request on; the request reads it back.
 */
#[TestsCommand(ProposeRuleDeclarationCommand::class)]
final class ProposeRuleDeclarationTest extends TestCase
{
    use RefreshHookDatabase;

    private TestStart $start;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->idleAgent('Test agent')->startSession('Test agent', 'Test agent');
        $this->start = $this->journal->testStartCalled('Test agent');
    }

    public function test_a_proposal_moves_its_request_on_to_wait_for_a_sample(): void
    {
        $requestId = $this->journal->actAs('Test agent')->run(new OpenShellRequestCommand(
            operation: 'acme verify',
            bindingDigest: str_repeat('a', 64),
            line: 'acme verify',
            workingFolder: '/projects/acme',
            reason: RequestPauseReason::UnknownCommand,
            projectSelectionKey: ProjectSelection::all()->key(),
        ))->get()->id;

        $receipt = $this->journal->runAsStart($this->start, new ProposeRuleDeclarationCommand(
            $requestId,
            json_encode(
                ['declarations' => [[...$this->declaration()->toArray(), 'request_id' => 'propose-1']]],
                JSON_THROW_ON_ERROR,
            ),
        ))->get();

        $request = ShellRequest::query()->findOrFail($requestId);
        $this->assertSame(RequestStatus::AwaitingSampleApproval, $request->status);
        $actual = RuleProposal::query()->where('shell_request_id', $requestId)->sole()->id;
        $this->assertSame(
            $receipt->proposalId,
            $actual,
        );
    }

    private function declaration(): RuleDeclaration
    {
        $proposed = AcmeDeclaration::proposedVerify();

        return RuleDeclaration::from([
            'request_id' => 'propose-1',
            'evidence' => $proposed->evidence,
            'examples' => array_map(fn (RuleExample $example) => $example->toArray(), $proposed->examples),
            'rule' => $proposed->rule->toArray(),
        ]);
    }
}
