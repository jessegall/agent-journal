<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Tunnels;

use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use Domain\JournalLinks\Commands\ChooseTunnel\ChooseTunnelCommand;
use Domain\JournalLinks\Commands\CloseTunnel\CloseTunnelCommand;
use Domain\JournalLinks\Enums\TunnelFault;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Jobs\CheckPublicAddress;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tests\Support\SeedsJournalTunnels;
use Domain\JournalLinks\Tunnels\TunnelKeeper;
use Illuminate\Process\FakeProcessDescription;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(TunnelKeeper::class)]
final class TunnelKeeperTest extends EngineTestCase
{
    use SeedsJournalTunnels;
    use WritesUpdaterReports;

    private const string ADDRESS = 'https://journal-abc.tunler.example';

    private const string UP = '06:01:00 tunnel up: '.self::ADDRESS.' -> tunnel-door:54707';

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingOwner();
        $this->fakeSecrets();
        $this->freezeTime();
        Bus::fake([CheckPublicAddress::class]);
    }

    public function test_nothing_runs_while_no_tunnel_is_chosen(): void
    {
        $keeper = $this->keeperOf(Process::describe()->runsFor(20));

        $keeper->run();

        Process::assertNothingRan();
    }

    public function test_the_front_door_gets_the_switch_when_the_keeper_starts(): void
    {
        $this->reportFolder();

        $folder = (string) config('journal.updates.folder');
        $keeper = $this->keeperOf(Process::describe()->runsFor(20));

        $keeper->run();

        $this->assertSame('off', File::get("{$folder}/tunnel-switch/machine-tunnel"));
    }

    public function test_it_notes_that_the_program_is_alive_and_a_new_start_forgets_what_was_printed(): void
    {
        $keeper = $this->keeperOf(Process::describe()->output(self::UP)->runsFor(20));

        $this->chosenTunnel('tunler');

        $keeper->run();
        $keeper->run();

        $this->travel(60)->seconds();

        $keeper->run();

        $this->travel(60)->seconds();

        $this->assertSame(self::ADDRESS, JournalTunnel::of('tunler')->servingAddress()->get());

        $this->dispatch(new ChooseTunnelCommand('tunler'));

        $this->assertTrue(JournalTunnel::of('tunler')->printed_address->isEmpty());
        $this->assertTrue(JournalTunnel::of('tunler')->seen_at->isEmpty());
    }

    public function test_nothing_runs_while_the_key_is_missing(): void
    {
        $keeper = $this->keeperOf(Process::describe()->runsFor(20));

        $this->dispatch(new ChooseTunnelCommand('ngrok'));

        $keeper->run();

        Process::assertNothingRan();
    }

    public function test_a_chosen_tunnel_opens_and_shows_its_address(): void
    {
        $keeper = $this->keeperOf(Process::describe()->output(self::UP)->runsFor(20));

        $this->chosenTunnel('tunler');

        $keeper->run();
        $keeper->run();
        $keeper->run();

        $tunnel = JournalTunnel::of('tunler');

        $this->assertSame(TunnelStatus::Open, $tunnel->state);
        $this->assertSame(self::ADDRESS, $tunnel->openAddress()->get());

        Process::assertRanTimes(static fn (): bool => true, 1);
    }

    public function test_the_public_address_is_opened_once_the_tunnel_is_and_not_at_each_round(): void
    {
        $keeper = $this->keeperOf(Process::describe()->output(self::UP)->runsFor(20));

        $this->chosenTunnel('tunler');

        $keeper->run();
        $keeper->run();
        $keeper->run();

        Bus::assertDispatchedTimes(CheckPublicAddress::class, 1);
    }

    public function test_the_program_gets_its_key_in_its_environment_and_nothing_of_the_journal(): void
    {
        $keeper = $this->keeperOf(Process::describe()->runsFor(20));

        $this->chosenTunnel('tunler', 'the-key');

        $keeper->run();

        Process::assertRan(static function (PendingProcess $process): bool {
            $launch = json_decode($process->input, true, flags: JSON_THROW_ON_ERROR);

            return $process->command === [PHP_BINARY, base_path('.docker/app/tunnel-client.php')]
                && $launch['command'][0] === '/opt/sharing/bin/tunler'
                && in_array('tunnel-door:54707', $launch['command'], true)
                && $launch['environment'] === [
                    'TUNLER_HOST' => 'tunler.example',
                    'TUNLER_SECRET' => 'the-key',
                ]
                && $process->environment['APP_KEY'] === false
                && $process->quietly;
        });
    }

    public function test_a_tunnel_that_is_closed_and_chosen_again_starts_its_program_again(): void
    {
        $keeper = $this->keeperOf(Process::describe()->output(self::UP)->runsFor(20));

        $this->chosenTunnel('tunler');

        $keeper->run();

        $this->dispatch(new CloseTunnelCommand());

        $keeper->run();

        $this->dispatch(new ChooseTunnelCommand('tunler'));

        $keeper->run();

        Process::assertRanTimes(static fn (): bool => true, 2);
    }

    public function test_a_refused_key_is_not_tried_again_until_there_is_another(): void
    {
        $refusal = Process::describe()->errorOutput('rejected by server: invalid or missing key (401 Unauthorized)');
        $keeper = $this->keeperOf($refusal);

        $tunnel = $this->chosenTunnel('tunler');

        $keeper->run();
        $keeper->run();

        $this->assertSame(TunnelStatus::Refused, $tunnel->refresh()->state);

        $this->travel(5)->minutes();

        $keeper->run();

        Process::assertRanTimes(static fn (): bool => true, 1);

        $this->chosenTunnel('tunler', 'another-key');

        $keeper->run();

        Process::assertRanTimes(static fn (): bool => true, 2);
    }

    public function test_a_program_that_ended_starts_again_at_once_and_then_after_a_growing_pause(): void
    {
        Log::spy();
        $keeper = $this->keeperOf(Process::describe()->output(self::UP));
        $tunnel = $this->chosenTunnel('tunler');

        $keeper->run();
        $keeper->run();

        $this->assertSame(TunnelStatus::Stopped, $tunnel->refresh()->state);
        $this->assertSame(TunnelFault::Ended, $tunnel->fault->get());
        Log::shouldHaveReceived('warning');

        $keeper->run();
        $keeper->run();
        $keeper->run();

        Process::assertRanTimes(static fn (): bool => true, 2);

        $this->travel(6)->seconds();

        $keeper->run();

        Process::assertRanTimes(static fn (): bool => true, 3);
    }

    public function test_replacing_the_background_worker_reopens_the_same_named_tunnel(): void
    {
        $provider = Process::describe()->output(self::UP)->runsFor(20);
        $keeper = $this->keeperOf($provider);
        $tunnel = $this->chosenTunnel('tunler');
        $name = $tunnel->name;

        $keeper->run();
        $keeper->run();

        $keeper->stop();

        $replacement = $this->keeperOf($provider);

        $replacement->run();
        $replacement->run();

        $tunnel->refresh();

        $this->assertSame($name, $tunnel->name);
        $this->assertSame(self::ADDRESS, $tunnel->openAddress()->get());
    }

    public function test_try_again_does_not_wait_for_the_pause(): void
    {
        $keeper = $this->keeperOf(Process::describe()->output(self::UP));

        $this->chosenTunnel('tunler');

        $this->tries($keeper, 1);

        $keeper->run();
        $keeper->run();

        $this->travel(1)->seconds();

        $this->dispatch(new ChooseTunnelCommand('tunler'));

        $keeper->run();

        Process::assertRanTimes(static fn (): bool => true, 3);
    }

    public function test_a_key_store_that_does_not_answer_is_tried_again_and_then_named(): void
    {
        $tunnel = $this->chosenTunnel('tunler');

        $this->mock(SecretStorage::class)
            ->shouldReceive('open')
            ->times(5)
            ->andThrow(SecretServiceUnreachable::failedWith('open', 500));

        $keeper = $this->keeperOf(Process::describe());

        foreach (range(1, 5) as $try) {
            $keeper->run();

            $this->travel(31)->seconds();
        }

        $this->assertSame(TunnelStatus::Stopped, $tunnel->refresh()->state);
        $this->assertSame(TunnelFault::KeyUnavailable, $tunnel->fault->get());
    }

    public function test_a_key_that_is_gone_from_the_storage_needs_another(): void
    {
        $keeper = $this->keeperOf(Process::describe()->runsFor(20));

        $tunnel = $this->chosenTunnel('tunler');

        $this->app->make(SecretStorage::class)->erase($tunnel->key_reference->get());

        $keeper->run();

        $this->assertSame(TunnelStatus::Refused, $tunnel->refresh()->state);
        $this->assertSame(TunnelFault::KeyLost, $tunnel->fault->get());

        Process::assertNothingRan();
    }

    public function test_a_name_of_someone_else_is_changed_once_and_then_left_alone_until_the_user_tries_again(): void
    {
        $taken = 'rejected by server: domain is owned by another user (403 Forbidden)';
        $keeper = $this->keeperOf(Process::describe()->errorOutput($taken));
        $tunnel = $this->chosenTunnel('tunler');
        $name = $tunnel->name;

        $keeper->run();
        $keeper->run();

        $renamed = $tunnel->refresh()->name;

        $this->assertNotSame($name, $renamed);

        foreach (range(1, 5) as $minute) {
            $keeper->run();

            $this->travel(61)->seconds();
        }

        $this->assertSame($renamed, $tunnel->refresh()->name);
        $this->assertSame(TunnelFault::NameTaken, $tunnel->fault->get());

        Process::assertRanTimes(static fn (): bool => true, 2);

        $this->dispatch(new ChooseTunnelCommand('tunler'));

        $keeper->run();

        Process::assertRanTimes(static fn (): bool => true, 3);
    }

    public function test_a_program_that_ends_without_a_word_did_not_start(): void
    {
        $keeper = $this->keeperOf(Process::describe());
        $tunnel = $this->chosenTunnel('tunler');

        $this->tries($keeper, 4);

        $this->assertSame(TunnelStatus::Starting, $tunnel->refresh()->state);
        $this->assertTrue($tunnel->fault->isEmpty());

        $this->tries($keeper, 1);

        $this->assertSame(TunnelStatus::Stopped, $tunnel->refresh()->state);
        $this->assertSame(TunnelFault::DidNotStart, $tunnel->fault->get());

        Process::assertRanTimes(static fn (): bool => true, 5);
    }

    public function test_a_name_that_is_still_held_is_tried_again_after_a_growing_pause(): void
    {
        $held = 'domain already has an active tunnel (409 Conflict); reconnecting in 1s';
        Process::fake(['*' => Process::sequence()
            ->push(Process::describe()->errorOutput($held))
            ->push(Process::describe()->errorOutput($held))
            ->push(Process::describe()->output(self::UP)->runsFor(20))]);
        $keeper = $this->app->make(TunnelKeeper::class);
        $tunnel = $this->chosenTunnel('tunler');

        foreach (range(1, 5) as $round) {
            $keeper->run();
        }

        Process::assertRanTimes(static fn (): bool => true, 2);
        $this->assertSame(TunnelStatus::Starting, $tunnel->refresh()->state);

        $this->travel(6)->seconds();

        $keeper->run();
        $keeper->run();

        $this->assertSame(TunnelStatus::Open, $tunnel->refresh()->state);
    }

    public function test_a_sign_in_after_a_refused_one_opens_with_the_first_start(): void
    {
        $refusal = 'rejected by server: invalid or missing key (401 Unauthorized)';
        Process::fake(['*' => Process::sequence()
            ->push(Process::describe()->errorOutput($refusal))
            ->push(Process::describe()->output(self::UP)->runsFor(20))]);
        $keeper = $this->app->make(TunnelKeeper::class);
        $tunnel = $this->chosenTunnel('tunler');

        $keeper->run();
        $keeper->run();

        $this->assertSame(TunnelStatus::Refused, $tunnel->refresh()->state);

        $this->chosenTunnel('tunler', 'another-key');

        $keeper->run();
        $keeper->run();

        $this->assertSame(TunnelStatus::Open, $tunnel->refresh()->state);

        Process::assertRanTimes(static fn (): bool => true, 2);
    }

    /**
     * Has the keeper start a program that ends and see it end, that many times, each after its pause.
     */
    private function tries(TunnelKeeper $keeper, int $times): void
    {
        foreach (range(1, $times) as $try) {
            $keeper->run();
            $keeper->run();

            $this->travel($try === 1 ? 3 : 31)->seconds();
        }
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
