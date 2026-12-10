<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Shell\Commands\ApproveSample\ApproveSampleCommand;
use App\Deprecated\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Deprecated\Shell\Commands\ProposeShellRule\ProposeShellRuleCommand;
use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Enums\RequestPauseReason;
use App\Deprecated\Shell\Exceptions\SampleRefused;
use App\Deprecated\Shell\Models\ShellRequest;
use Tests\Fixtures\Agents\TestStart;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Processes\ProcessOutputDisk;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\TestCase;

/**
 * The owner approves a sample run of a proposed declaration; an agent cannot, and a declaration without effects
 * cannot be approved for a sample.
 */
#[TestsCommand(ApproveSampleCommand::class)]
final class ApproveSampleTest extends TestCase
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

    public function test_a_declaration_without_effects_cannot_be_approved_for_a_sample(): void
    {
        $other = $this->journal->actAsAgentIds(
            $this->start->agent->id,
            $this->start->session->id,
        )->runUnkeyed(new OpenShellRequestCommand(
            operation: 'acme verify',
            bindingDigest: str_repeat('c', 64),
            line: 'acme verify --all',
            workingFolder: sys_get_temp_dir(),
            reason: RequestPauseReason::UnknownCommand,
            projectSelectionKey: ProjectSelection::all()->key(),
        ))->get()->id;
        $rule = AcmeDeclaration::verify()->toArray();
        $rule['classes'] = ['classes' => []];
        $noEffects = AcmeDeclaration::proposed(ShellRule::from($rule));
        $this->journal->runAsStart(
            $this->start,
            new ProposeShellRuleCommand($other, 'request-2', $noEffects),
        );
        $digest = ShellRequest::query()->findOrFail($other)->source_digest;

        $this->assertThrows(
            fn () => $this->journal->actAsUserId(TestId::of(7))->runUnkeyed(new ApproveSampleCommand($other, 1, $digest))->get()->id,
            SampleRefused::class,
        );
    }

    private function approval(): ApproveSampleCommand
    {
        return new ApproveSampleCommand($this->requestId, 1, $this->request()->source_digest);
    }

    private function request(): ShellRequest
    {
        return ShellRequest::query()->findOrFail($this->requestId);
    }
}
