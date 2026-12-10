<?php

declare(strict_types=1);

namespace Tests\Commands\Shell;

use App\Access\Exceptions\ActorNotAllowed;
use App\Projects\Dtos\ProjectSelection;
use App\Shell\Commands\CancelShellRequest\CancelShellRequestCommand;
use App\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Shell\Enums\RequestPauseReason;
use App\Shell\Enums\RequestStatus;
use App\Shell\Exceptions\RequestTransitionRefused;
use App\Shell\Models\ShellRequest;
use App\Support\PlainValue;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * An agent cancels its request, which stays readable while a new attempt opens a new one; another agent cannot
 * cancel it, and no state is skipped.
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

    public function test_another_agent_cannot_cancel_it_and_no_state_is_skipped(): void
    {
        $first = $this->open($this->journal->localAgentId('agent-1'), '/projects/acme');

        $this->assertThrows(
            fn () => $this->journal->runAsAgentId($this->journal->localAgentId('agent-2'), new CancelShellRequestCommand($first)),
            ActorNotAllowed::class,
        );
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
