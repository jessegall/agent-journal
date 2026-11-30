<?php

declare(strict_types=1);

namespace Tests\Commands\Accounts;

use App\Access\Values\OwnerAuthority;
use App\Accounts\Commands\CancelAccountStarts\CancelAccountStartsCommand;
use App\Accounts\Contracts\AccountStarts;
use App\Actors\Contracts\CurrentActorSetter;
use App\Actors\Contracts\IdentityLinks;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\CommandTransaction;
use App\Events\Sessions\AccountUseChanged;
use App\Hosts\Protocol\HostInstructionType;
use App\Hosts\Protocol\HostProcessReportType;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Models\Hosts\HostInstruction;
use App\Models\Sessions\SessionProcess;
use App\Projects\Commands\RevokeHost\RevokeHostCommand;
use App\Sessions\PendingStartRegistration;
use App\Sessions\StartSessions;
use App\Support\ActorReference;
use App\Support\RecordIdentity;
use App\Values\SelectedAccount;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\Fixtures\Agents\TestSelections;
use Tests\Fixtures\Links\Note;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Hosts\TestEnrolledHost;
use Tests\Support\Hosts\TestHostProcess;
use Tests\Support\TestIds;
use Tests\TestCase;

/**
 * Maintenance cancels the starts of an account that no host claimed yet, so they never make a process, instructions every live
 * process of its other starts to stop, so they end with it, and says the account's use changed only when it cancelled
 * one.
 */
#[TestsCommand(CancelAccountStartsCommand::class)]
final class CancelAccountStartsTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = [
        'agents',
        'agent_sessions',
        'session_tokens',
        'agent_stacks',
        'hook_calls',
        'links',
        'session_processes',
        'command_receipts',
        'hosts',
        'host_processes',
        'host_instructions',
    ];

    /**
     * An account's link alias whose table this test never creates: linking and reading by identity must not load it.
     */
    private const string ACCOUNT_TYPE = 'fixtures.note';

    private Agent $agent;

    /**
     * @var array<string, SessionProcess>
     */
    private array $starts = [];

    protected function setUp(): void
    {
        parent::setUp();

        Relation::morphMap([self::ACCOUNT_TYPE => Note::class]);
        $this->agent = $this->journal->idleAgent('Test agent', 'main-agent')->agentCalled('Test agent');
        $this->actAsOwner();
    }

    public function test_only_the_unclaimed_starts_are_cancelled_and_a_second_cancel_finds_none(): void
    {
        $account = $this->account();
        $claimed = $this->sessionOn($account);
        $pending = $this->sessionOn($account);
        $this->assertTrue($this->starts[$claimed->id]->claim());
        Event::fake([AccountUseChanged::class]);

        $first = $this->bus()->run(new CancelAccountStartsCommand($account));
        $second = $this->bus()->run(new CancelAccountStartsCommand($account));

        $this->assertSame([1, 0], [$first, $second]);
        $this->assertFalse($this->starts[$pending->id]->refresh()->claim());
        Event::assertDispatchedTimes(AccountUseChanged::class, 1);
    }

    public function test_every_live_process_of_the_accounts_claimed_starts_is_ordered_to_stop(): void
    {
        $account = $this->account();
        $running = $this->sessionOn($account);
        $this->journal->enrollHost('Mac', [base_path()])
            ->host('Mac', fn (TestEnrolledHost $mac) => $mac->openProcessForStart('terminal', $running->id))
            ->hostProcess('terminal', fn (TestHostProcess $terminal) => $terminal
                ->report(HostProcessReportType::Running));

        $this->actAsOwner();

        $this->bus()->run(new CancelAccountStartsCommand($account));

        $this->journal->assertResult(
            [HostInstructionType::OpenProcess, HostInstructionType::Stop],
            array_map(fn (HostInstruction $instruction) => $instruction->type, $this->journal->hostInstructionsOf('terminal')),
        );
    }

    public function test_a_revoked_host_ends_its_running_sessions_so_their_account_is_free_again(): void
    {
        $account = $this->account();
        $running = $this->sessionOn($account);
        $this->journal->enrollHost('Mac', [base_path()])
            ->host('Mac', fn (TestEnrolledHost $mac) => $mac->openProcessForStart('terminal', $running->id))
            ->hostProcess('terminal', fn (TestHostProcess $terminal) => $terminal
                ->report(HostProcessReportType::Running));

        $this->journal->asSystem(new RevokeHostCommand('Mac'));

        $this->journal->assertResult(
            [true, 0],
            [$running->refresh()->hasEnded(), SessionProcess::countUnresolvedOf($account)],
        );
    }

    private function account(): RecordIdentity
    {
        return new RecordIdentity(self::ACCOUNT_TYPE, (string) Str::ulid());
    }

    private function start(): AgentSession
    {
        return $this->app->make(StartSessions::class)
            ->start($this->agent, TestSelections::of('claude-code'), TestSelections::requestId())
            ->session;
    }

    private function sessionOn(RecordIdentity $account): AgentSession
    {
        $session = $this->start();
        $this->passCommandTransaction();
        $selected = new SelectedAccount($account, 'claude-code', '/journal/accounts/test', 1);
        $this->starts[$session->id] = $this->app->make(PendingStartRegistration::class)->register($session, $selected);

        return $session;
    }

    /**
     * The bus's own transaction check is proved by its tests; here the link is written as a start command would.
     */
    private function passCommandTransaction(): void
    {
        $this->app->instance(CommandTransaction::class, new class implements CommandTransaction
        {
            public function assertRunning(Connection $connection): void {}
        });
        $this->app->forgetInstance(IdentityLinks::class);
    }

    private function actAsOwner(): void
    {
        $this->app->make(CurrentActorSetter::class)->set(
            ActorReference::forUser(TestIds::of(1)),
            new OwnerAuthority('test'),
        );
    }

    private function uses(): AccountStarts
    {
        return $this->app->make(AccountStarts::class);
    }

    private function bus(): CommandBus
    {
        return $this->app->make(CommandBus::class);
    }
}
