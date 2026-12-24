<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Tunnels;

use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\JournalLinks\Commands\ChooseTunnel\ChooseTunnelCommand;
use Domain\JournalLinks\Commands\CloseTunnel\CloseTunnelCommand;
use Domain\JournalLinks\Enums\TunnelProvider;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tests\Support\SeedsJournalTunnels;
use Domain\JournalLinks\Tunnels\TunnelKeeper;
use Illuminate\Process\FakeProcessDescription;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(TunnelKeeper::class)]
final class TunnelKeeperTest extends EngineTestCase
{
    use SeedsJournalTunnels;

    private const string ADDRESS = 'https://journal-abc.tunler.example';

    private const string UP = '06:01:00 tunnel up: '.self::ADDRESS.' -> web:54707';

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingOwner();
        $this->fakeSecrets();
        $this->freezeTime();
    }

    public function test_nothing_runs_while_no_tunnel_is_chosen(): void
    {
        $keeper = $this->keeperOf(Process::describe()->runsFor(20));

        $keeper->run();

        Process::assertNothingRan();
    }

    public function test_nothing_runs_while_the_key_is_missing(): void
    {
        $keeper = $this->keeperOf(Process::describe()->runsFor(20));

        $this->dispatch(new ChooseTunnelCommand(TunnelProvider::Ngrok));

        $keeper->run();

        Process::assertNothingRan();
    }

    public function test_a_chosen_tunnel_opens_and_shows_its_address(): void
    {
        $keeper = $this->keeperOf(Process::describe()->output(self::UP)->runsFor(20));

        $this->chosenTunnel(TunnelProvider::Tunler);

        $keeper->run();
        $keeper->run();
        $keeper->run();

        $tunnel = JournalTunnel::of(TunnelProvider::Tunler);

        $this->assertSame(TunnelStatus::Open, $tunnel->state);
        $this->assertSame(self::ADDRESS, $tunnel->openAddress()->get());

        Process::assertRanTimes(static fn (): bool => true, 1);
    }

    public function test_the_program_gets_its_key_in_its_environment_and_nothing_of_the_journal(): void
    {
        $keeper = $this->keeperOf(Process::describe()->runsFor(20));

        $this->chosenTunnel(TunnelProvider::Tunler, 'the-key');

        $keeper->run();

        Process::assertRan(static fn (PendingProcess $process): bool => (
            ! str_contains(implode(' ', $process->command), 'the-key')
            && $process->environment['TUNLER_SECRET'] === 'the-key'
            && $process->environment['APP_KEY'] === false
            && $process->quietly
        ));
    }

    public function test_a_tunnel_that_is_closed_and_chosen_again_starts_its_program_again(): void
    {
        $keeper = $this->keeperOf(Process::describe()->output(self::UP)->runsFor(20));

        $this->chosenTunnel(TunnelProvider::Tunler);

        $keeper->run();

        $this->dispatch(new CloseTunnelCommand());

        $keeper->run();

        $this->dispatch(new ChooseTunnelCommand(TunnelProvider::Tunler));

        $keeper->run();

        Process::assertRanTimes(static fn (): bool => true, 2);
    }

    public function test_a_refused_key_is_not_tried_again_until_there_is_another(): void
    {
        $refusal = Process::describe()->errorOutput('rejected by server: invalid or missing key (401 Unauthorized)');
        $keeper = $this->keeperOf($refusal);

        $tunnel = $this->chosenTunnel(TunnelProvider::Tunler);

        $keeper->run();
        $keeper->run();

        $this->assertSame(TunnelStatus::Refused, $tunnel->refresh()->state);

        $this->travel(5)->minutes();

        $keeper->run();

        Process::assertRanTimes(static fn (): bool => true, 1);

        $this->chosenTunnel(TunnelProvider::Tunler, 'another-key');

        $keeper->run();

        Process::assertRanTimes(static fn (): bool => true, 2);
    }

    public function test_a_program_that_ended_starts_again_after_a_minute(): void
    {
        $keeper = $this->keeperOf(Process::describe()->output(self::UP));

        $tunnel = $this->chosenTunnel(TunnelProvider::Tunler);

        $keeper->run();
        $keeper->run();
        $keeper->run();

        $this->assertSame(TunnelStatus::Stopped, $tunnel->refresh()->state);

        Process::assertRanTimes(static fn (): bool => true, 1);

        $this->travel(61)->seconds();

        $keeper->run();

        Process::assertRanTimes(static fn (): bool => true, 2);
    }

    public function test_try_again_does_not_wait_for_that_minute(): void
    {
        $keeper = $this->keeperOf(Process::describe()->output(self::UP));

        $this->chosenTunnel(TunnelProvider::Tunler);

        $keeper->run();
        $keeper->run();

        $this->dispatch(new ChooseTunnelCommand(TunnelProvider::Tunler));

        $keeper->run();

        Process::assertRanTimes(static fn (): bool => true, 2);
    }

    public function test_a_key_that_is_gone_from_the_storage_needs_another(): void
    {
        $keeper = $this->keeperOf(Process::describe()->runsFor(20));

        $tunnel = $this->chosenTunnel(TunnelProvider::Tunler);

        $this->app->make(SecretStorage::class)->erase($tunnel->key_reference->get());

        $keeper->run();

        $this->assertSame(TunnelStatus::Refused, $tunnel->refresh()->state);

        Process::assertNothingRan();
    }

    /**
     * A keeper whose programs all print and end as described.
     */
    private function keeperOf(FakeProcessDescription $described): TunnelKeeper
    {
        Process::fake(['*' => $described]);

        return $this->app->make(TunnelKeeper::class);
    }
}
