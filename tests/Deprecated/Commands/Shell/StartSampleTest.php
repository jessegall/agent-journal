<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Projects\Dtos\ProjectSelection;
use App\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Shell\Commands\ProposeShellRule\ProposeShellRuleCommand;
use App\Shell\Commands\StartSample\StartSampleCommand;
use App\Shell\Enums\RequestPauseReason;
use App\Shell\Enums\RequestStatus;
use App\Shell\Exceptions\SampleRefused;
use Tests\Fixtures\Agents\TestStart;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Processes\ProcessOutputDisk;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A sample run before the owner approved it is refused, naming the step it waits on.
 */
#[TestsCommand(StartSampleCommand::class)]
final class StartSampleTest extends TestCase
{
    use RefreshHookDatabase;

    private TestStart $start;

    private string $requestId;

    protected function setUp(): void
    {
        parent::setUp();

        ProcessOutputDisk::fake();
        $this->start = $this->journal->signedStart('Test agent');
        $this->requestId = $this->journal->actAsAgentIds(
            $this->start->agent->id,
            $this->start->session->id,
        )->runUnkeyed(new OpenShellRequestCommand(
            operation: 'acme verify',
            bindingDigest: str_repeat('a', 64),
            line: 'acme verify',
            workingFolder: sys_get_temp_dir(),
            reason: RequestPauseReason::UnknownCommand,
            projectSelectionKey: ProjectSelection::all()->key(),
        ))->get()->id;
        $this->journal->runAsStart(
            $this->start,
            new ProposeShellRuleCommand($this->requestId, 'request-1', AcmeDeclaration::proposedVerify()),
        );
    }

    public function test_a_sample_run_before_the_owner_approved_is_refused_with_the_waiting_step(): void
    {
        try {
            $this->journal->runAsStart(
                $this->start,
                new StartSampleCommand($this->requestId, 'no-permit', 'first'),
            );
            $this->fail('The sample started without an approval.');
        } catch (SampleRefused $refusal) {
            $needle = RequestStatus::AwaitingSampleApproval->nextStep($this->requestId, 'acme verify')->command;
            $this->assertStringContainsString(
                $needle,
                $refusal->getMessage(),
            );
        }
    }
}
