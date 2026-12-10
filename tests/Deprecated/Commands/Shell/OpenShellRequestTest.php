<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Deprecated\Shell\Enums\RequestPauseReason;
use App\Deprecated\Shell\Enums\RequestStatus;
use App\Deprecated\Shell\Models\ShellRequest;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * An agent opens a request for an unknown command: opening twice gives the same request with its propose step, another
 * agent gets its own, in its own project, and a fresh read gives the same state and next step.
 */
#[TestsCommand(OpenShellRequestCommand::class)]
final class OpenShellRequestTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->project('Shop')
            ->idleAgent('Ada')
            ->idleAgent('Bo')
            ->idleAgent('Cy', 'agent', 'Shop');
    }

    private const string PROPOSE_STEP = 'shell_types_propose for request %s';

    public function test_opening_twice_returns_the_same_request_with_its_propose_step(): void
    {
        $first = $this->open('Ada', '/projects/acme');
        $second = $this->open('Ada', '/projects/acme');

        $request = ShellRequest::query()->findOrFail($first);
        $this->assertSame($first, $second);
        $this->assertSame(RequestStatus::CollectingDeclaration, $request->status);
        $this->assertStringStartsWith(sprintf(self::PROPOSE_STEP, $first), $request->nextStep->command);
    }

    public function test_another_agent_gets_its_request_in_its_project(): void
    {
        $first = $this->open('Ada', '/projects/acme');
        $local = ShellRequest::query()->findOrFail($first)->project_id;
        $this->assertNotSame($first, $this->open('Bo', '/projects/acme'));

        $other = ShellRequest::query()->findOrFail($this->open('Cy', '/projects/acme'));

        $this->assertSame($this->journal->agentCalled('Ada')->project_id, $local);
        $this->assertSame($this->journal->projectCalled('Shop')->id, $other->project_id);
    }

    public function test_a_fresh_read_gives_the_same_state_and_next_step(): void
    {
        $first = $this->open('Ada', '/projects/acme');
        ShellRequest::query()->findOrFail($first)->propose();

        $again = ShellRequest::query()->findOrFail($first);
        $this->assertSame(RequestStatus::AwaitingSampleApproval, $again->status);
        $this->assertSame(RequestStatus::AwaitingSampleApproval->nextStep($first, 'acme verify')->command, $again->nextStep->command);
    }

    private function open(string $agent, string $folder): string
    {
        $called = $this->journal->agentCalled($agent);
        $agentId = $called->id;
        // The agent's own project is the one its tool calls select.
        $selection = $called->project_id === null ? ProjectSelection::all() : ProjectSelection::of($called->project_id);

        return $this->journal->runAsAgentId(
            $agentId,
            new OpenShellRequestCommand(
                operation: 'acme verify',
                bindingDigest: str_repeat('a', 64),
                line: 'acme verify --all',
                workingFolder: $folder,
                reason: RequestPauseReason::UnknownCommand,
                projectSelectionKey: $selection->key(),
            ),
        )->id;
    }
}
