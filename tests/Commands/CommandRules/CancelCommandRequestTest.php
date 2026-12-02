<?php

declare(strict_types=1);

namespace Tests\Commands\CommandRules;

use App\CommandRules\Commands\CancelCommandRequest\CancelCommandRequestCommand;
use App\CommandRules\Commands\OpenCommandRequest\OpenCommandRequestCommand;
use App\CommandRules\Enums\RequestPauseReason;
use App\CommandRules\Enums\RequestStatus;
use App\CommandRules\Exceptions\RequestTransitionRefused;
use App\CommandRules\Models\CommandRequest;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * An agent cancels its request, which stays readable while a new attempt opens a new one; another agent cannot
 * cancel it, and no state is skipped.
 */
#[TestsCommand(CancelCommandRequestCommand::class)]
final class CancelCommandRequestTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->placeBareAgentsInLocalProject();
    }

    public function test_a_cancelled_request_stays_readable_and_a_new_attempt_opens_a_new_one(): void
    {
        $first = $this->open('agent-1', '/projects/acme');
        $this->journal->runAsAgentId('agent-1', new CancelCommandRequestCommand($first));

        $request = CommandRequest::query()->findOrFail($first);
        $this->assertSame(RequestStatus::Cancelled, $request->status);
        $this->assertSame([], $request->nextStep->steps);
        $this->assertNotSame($first, $this->open('agent-1', '/projects/acme'));
    }

    public function test_another_agent_cannot_cancel_it_and_no_state_is_skipped(): void
    {
        $first = $this->open('agent-1', '/projects/acme');

        $this->assertThrows(
            fn () => $this->journal->runAsAgentId('agent-2', new CancelCommandRequestCommand($first)),
            RequestTransitionRefused::class,
        );
        $this->assertThrows(
            fn () => CommandRequest::query()->findOrFail($first)->approve(),
            RequestTransitionRefused::class,
        );
    }

    private function open(string $agentId, string $folder): string
    {
        return $this->journal->runAsAgentId(
            $agentId,
            new OpenCommandRequestCommand(
                'acme verify',
                str_repeat('a', 64),
                'acme verify --all',
                $folder,
                RequestPauseReason::UnknownCommand,
            ),
        );
    }
}
