<?php

declare(strict_types=1);

namespace Tests\Commands\Hosts;

use App\Agents\Drivers\Enums\DriverType;
use App\Exceptions\WorkerReplaced;
use App\Hosts\Commands\ClaimHostWorker\ClaimHostWorkerCommand;
use App\Hosts\Commands\ClaimRuntimeRequests\ClaimRuntimeRequestsCommand;
use App\Hosts\Enums\HostProcessPurpose;
use App\Hosts\Protocol\HostProcessType;
use Tests\Support\Agents\TestAgent;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Hosts\TestEnrolledHost;
use Tests\Support\WithActiveAccount;
use Tests\TestCase;

/**
 * The worker that holds a process claims the waiting requests of the process's runtime, each once; a replaced worker
 * is refused and claims nothing.
 */
#[TestsCommand(ClaimRuntimeRequestsCommand::class)]
final class ClaimRuntimeRequestsTest extends TestCase
{
    use CommitsHookRows;
    use WithActiveAccount;

    private const array TABLES = [
        'hosts',
        'host_processes',
        'host_instructions',
        'agents',
        'agent_sessions',
        'session_tokens',
        'agent_stacks',
        'hook_calls',
        'agent_runtimes',
        'driver_requests',
        'driver_turns',
        'accounts',
        'active_accounts',
        'session_processes',
        'inboxes',
        'inbox_members',
        'links',
        'users',
    ];

    public function test_the_current_worker_claims_the_runtimes_request_once_and_a_replaced_one_is_refused(): void
    {
        $this->chooseActiveAccounts();
        $this->journal->owner()->showDriverArrangements()->idleAgent('Driven')->enrollHost('Mac', [base_path()]);
        $this->journal->withAgent('Driven', fn (TestAgent $driven) => $driven
            ->openRuntime('Mac', base_path(), driverType: DriverType::Terminal, firstMessage: 'hello'));
        $opened = $this->journal->openedRuntimeOf('Driven');
        $this->journal->host('Mac', fn (TestEnrolledHost $mac) => $mac
            ->openProcess('shell', runtimeId: $opened->runtimeId, purpose: HostProcessPurpose::AgentTerminal));
        $id = $this->journal->hostProcessCalled('shell')->id;
        $generation = $this->journal->asSystem(new ClaimHostWorkerCommand($id));

        $first = $this->journal->asSystem(new ClaimRuntimeRequestsCommand($id, $generation, 10));
        $again = $this->journal->asSystem(new ClaimRuntimeRequestsCommand($id, $generation, 10));

        $this->journal
            ->assertRefused(
                WorkerReplaced::class,
                fn () => $this->journal->asSystem(new ClaimRuntimeRequestsCommand($id, $generation - 1, 10)),
            )
            ->assertResult([1, 0], [count($first->requests), count($again->requests)]);
    }

    public function test_a_probe_of_the_runtime_claims_none_of_its_requests(): void
    {
        $this->chooseActiveAccounts();
        $this->journal->owner()->showDriverArrangements()->idleAgent('Driven')->enrollHost('Mac', [base_path()]);
        $this->journal->withAgent('Driven', fn (TestAgent $driven) => $driven
            ->openRuntime('Mac', base_path(), driverType: DriverType::Terminal, firstMessage: 'hello'));
        $opened = $this->journal->openedRuntimeOf('Driven');
        $this->journal->host('Mac', fn (TestEnrolledHost $mac) => $mac
            ->openProcess('probe', HostProcessType::Pipe, $opened->runtimeId, HostProcessPurpose::SignInProbe));
        $id = $this->journal->hostProcessCalled('probe')->id;
        $generation = $this->journal->asSystem(new ClaimHostWorkerCommand($id));

        $claimed = $this->journal->asSystem(new ClaimRuntimeRequestsCommand($id, $generation, 10));

        $this->journal->assertResult(0, count($claimed->requests));
    }
}
