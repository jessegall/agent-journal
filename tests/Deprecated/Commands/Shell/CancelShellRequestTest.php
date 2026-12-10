<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Shell\Commands\CancelShellRequest\CancelShellRequestCommand;
use App\Deprecated\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Deprecated\Shell\Enums\RequestPauseReason;
use App\Deprecated\Shell\Enums\RequestStatus;
use App\Deprecated\Shell\Exceptions\RequestTransitionRefused;
use App\Deprecated\Shell\Models\ShellRequest;
use App\Deprecated\Support\PlainValue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * An agent cancels its request, which stays readable while a new attempt opens a new one; no state is
 * skipped.
 */
#[TestsCommand(CancelShellRequestCommand::class)]
final class CancelShellRequestTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_cancelled_request_stays_readable_and_a_new_attempt_opens_a_new_one(): void
    {
        $first = $this->open($this->journal->localAgentId('agent-1'), '/projects/acme');
        $cancel = new CancelShellRequestCommand($first);
        $this->journal->actAsAgentId($this->journal->localAgentId('agent-1'))->run($cancel, 'cancel-first');
        $receipt = $this->journal->commandReceipt($cancel, 'cancel-first');
        $this->assertSame(PlainValue::digestOf($cancel), $receipt->fingerprint);
        $this->assertSame($first, $this->journal->run($cancel, 'cancel-first')->get()->id);

        $request = ShellRequest::query()->findOrFail($first);
        $this->assertSame('core.shell.shell-request', $request->getMorphClass());
        $this->assertSame(RequestStatus::Cancelled, $request->status);
        $this->assertSame([], $request->nextStep->steps);
        $this->assertNotSame($first, $this->open($this->journal->localAgentId('agent-1'), '/projects/acme'));
    }

    public function test_no_state_is_skipped(): void
    {
        $first = $this->open($this->journal->localAgentId('agent-1'), '/projects/acme');

        $this->assertThrows(
            fn () => ShellRequest::query()->findOrFail($first)->approve(),
            RequestTransitionRefused::class,
        );
    }

    private function open(string $agentId, string $folder): string
    {
        return $this->journal->runAsAgentId(
            $agentId,
            new OpenShellRequestCommand(
                operation: 'acme verify',
                bindingDigest: str_repeat('a', 64),
                line: 'acme verify --all',
                workingFolder: $folder,
                reason: RequestPauseReason::UnknownCommand,
                projectSelectionKey: ProjectSelection::all()->key(),
            ),
        )->id;
    }
}
