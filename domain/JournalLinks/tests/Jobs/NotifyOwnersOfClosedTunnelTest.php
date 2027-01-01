<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Jobs;

use App\Engine\Options\Some;
use Domain\JournalLinks\Commands\RecordTunnelState\RecordTunnelStateCommand;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelFault;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Jobs\NotifyOwnersOfClosedTunnel;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Domain\JournalLinks\Tests\Support\SeedsJournalTunnels;
use Domain\Notifications\Contracts\NotificationsApi;
use Domain\Notifications\Models\Notification;
use Domain\Notifications\Tests\Support\InterruptsNotifications;
use Mockery;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NotifyOwnersOfClosedTunnel::class)]
final class NotifyOwnersOfClosedTunnelTest extends EngineTestCase
{
    use InterruptsNotifications;
    use SeedsJournalLinks;
    use SeedsJournalTunnels;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeTime();
    }

    public function test_a_refused_sign_in_is_told_once_and_not_every_minute(): void
    {
        $owner = $this->actingOwner();

        $this->fakeSecrets();

        $tunnel = $this->chosenTunnel('tunler');

        $this->report($tunnel, new TunnelReading(TunnelStatus::Refused));

        $refused = __('journal-links.tunnel.refused', ['service' => 'Tunler']);

        $this->mock(NotificationsApi::class)
            ->expects('create')
            ->once()
            ->with(__('journal-links.tunnels.told.title'), $refused, $owner->actorId(), Mockery::type(Some::class));

        $this->lookEveryMinuteFor(3);
    }

    public function test_the_owner_has_the_notification_while_nobody_acts(): void
    {
        $owner = $this->actingOwner();

        $this->fakeSecrets();

        $this->report($this->chosenTunnel('tunler'), new TunnelReading(TunnelStatus::Refused));
        $this->lookEveryMinuteFor(1);

        $this->assertSame($owner->actorId(), Notification::query()->sole()->recipient);
    }

    public function test_a_closed_tunnel_is_told_after_ten_minutes_while_a_chat_is_shared(): void
    {
        $this->fakeSecrets();

        $this->hostLink($this->actingOwner());

        $tunnel = $this->chosenTunnel('tunler');

        $this->report($tunnel, TunnelReading::closedFor(TunnelFault::NotReached));

        $notifications = $this->mock(NotificationsApi::class);

        $this->lookEveryMinuteFor(9);

        $notifications->expects('create')->once();

        $this->lookEveryMinuteFor(4);

        $this->report($tunnel, new TunnelReading(TunnelStatus::Open, new Some('https://a.tunler.example')));
        $this->report($tunnel, TunnelReading::closedFor(TunnelFault::NotReached));

        $notifications->expects('create')->once();

        $this->lookEveryMinuteFor(12);
    }

    #[TestWith([1], 'before the first owner')]
    #[TestWith([2], 'between the two owners')]
    public function test_an_interrupted_notice_reaches_each_owner_once_for_each_outage(int $interruptedAt): void
    {
        $owners = [$this->actingOwner()->actorId(), $this->makeOwner($this->newActor())->actorId()];

        $this->fakeSecrets();

        $tunnel = $this->chosenTunnel('tunler');

        $this->report($tunnel, new TunnelReading(TunnelStatus::Refused));
        $this->dispatchInterrupted($interruptedAt, new NotifyOwnersOfClosedTunnel());
        $this->lookEveryMinuteFor(2);

        $this->assertSame([1, 1], $this->notificationsOfEach($owners));

        $this->report($tunnel, new TunnelReading(TunnelStatus::Open, new Some('https://a.tunler.example')));
        $this->travel(1)->minutes();
        $this->report($tunnel, new TunnelReading(TunnelStatus::Refused));
        $this->lookEveryMinuteFor(2);

        $this->assertSame([2, 2], $this->notificationsOfEach($owners));
    }

    public function test_nobody_is_told_of_a_closed_tunnel_nothing_uses(): void
    {
        $this->actingOwner();
        $this->fakeSecrets();

        $this->report($this->chosenTunnel('tunler'), TunnelReading::closedFor(TunnelFault::NotReached));

        $this->mock(NotificationsApi::class)->shouldNotReceive('create');

        $this->lookEveryMinuteFor(12);
    }

    /**
     * Keeps how the tunnel is by its program.
     */
    private function report(JournalTunnel $tunnel, TunnelReading $reading): void
    {
        $this->dispatch(new RecordTunnelStateCommand($tunnel->id, $reading));
    }

    /**
     * Has the job run each minute as the clock does, for so many minutes, while nobody acts.
     */
    private function lookEveryMinuteFor(int $minutes): void
    {
        foreach (range(1, $minutes) as $minute) {
            $this->travel(1)->minutes();

            dispatch_sync(new NotifyOwnersOfClosedTunnel());
        }
    }
}
