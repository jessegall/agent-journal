<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Jobs;

use App\Engine\Options\Some;
use Domain\JournalLinks\Commands\RecordTunnelState\RecordTunnelStateCommand;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelServiceStatus;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Jobs\CheckPublicAddress;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Support\PublicAddressGauge;
use Domain\JournalLinks\Tests\Support\OpensTunnels;
use Domain\JournalLinks\Tests\Support\SeedsJournalTunnels;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CheckPublicAddress::class)]
final class CheckPublicAddressTest extends EngineTestCase
{
    use OpensTunnels;
    use SeedsJournalTunnels;

    private const string ADDRESS = 'https://journal-abc.tunler.example';

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingOwner();
        $this->fakeSecrets();
        $this->freezeTime();
    }

    #[TestWith([200, 404, TunnelServiceStatus::InUse, 0])]
    #[TestWith([502, 404, TunnelServiceStatus::PagesUnreachable, 1])]
    #[TestWith([200, 503, TunnelServiceStatus::ViewerUnreachable, 1])]
    public function test_the_row_and_health_say_which_part_fails(
        int $page,
        int $viewer,
        TunnelServiceStatus $status,
        int $failures,
    ): void {
        Http::fake([
            self::ADDRESS.'/view' => Http::response($this->shippedPage(), $page),
            self::ADDRESS.'/view/open' => Http::response('', $viewer),
        ]);

        $tunnel = $this->openTunnel();

        $this->check($tunnel);

        $this->assertSame($status, TunnelServiceStatus::of(new Some($tunnel->refresh())));
        $this->assertEquals($failures, $this->app->make(PublicAddressGauge::class)->read()->get()->value);
    }

    public function test_another_page_than_the_one_shipped_is_no_shared_page(): void
    {
        Http::fake(['*' => Http::response('a page of the tunnel service')]);

        $tunnel = $this->openTunnel();

        $this->check($tunnel);

        $this->assertSame(
            TunnelServiceStatus::PagesUnreachable,
            TunnelServiceStatus::of(new Some($tunnel->refresh())),
        );
        Http::assertSentCount(1);
    }

    public function test_a_page_that_goes_on_past_the_shipped_one_is_no_shared_page(): void
    {
        Http::fake(['*' => Http::response($this->shippedPage().str_repeat('a', 100_000))]);

        $tunnel = $this->openTunnel();

        $this->check($tunnel);

        $this->assertSame(
            TunnelServiceStatus::PagesUnreachable,
            TunnelServiceStatus::of(new Some($tunnel->refresh())),
        );
    }

    public function test_an_address_this_server_cannot_reach_is_not_called_broken(): void
    {
        Http::fake(['*' => static fn () => throw new ConnectionException('No route.')]);

        $tunnel = $this->openTunnel();

        $this->check($tunnel);

        $this->assertSame(TunnelServiceStatus::InUse, TunnelServiceStatus::of(new Some($tunnel->refresh())));
        $this->assertEquals(0, $this->app->make(PublicAddressGauge::class)->read()->get()->value);
    }

    public function test_the_viewer_is_asked_to_open_a_link_as_the_page_does(): void
    {
        Http::fake([
            self::ADDRESS.'/view' => Http::response($this->shippedPage()),
            self::ADDRESS.'/view/open' => Http::response('', 404),
        ]);

        $this->check($this->openTunnel());

        Http::assertSent(static fn (Request $request): bool => $request->method() === 'POST'
            && $request->hasHeader('Origin', self::ADDRESS)
            && $request->hasHeader('Journal-View-Open', '1')
            && strlen($request['secret']) === 43);
    }

    public function test_a_tunnel_counts_as_starting_until_its_address_was_opened(): void
    {
        $this->assertSame(TunnelServiceStatus::Starting, TunnelServiceStatus::of(new Some($this->openTunnel())));
    }

    public function test_a_closed_tunnel_is_not_looked_at(): void
    {
        Http::fake();

        $tunnel = $this->openTunnel();

        $this->dispatch(new RecordTunnelStateCommand($tunnel->id, new TunnelReading(TunnelStatus::Stopped)));

        $this->check($tunnel);

        Http::assertNothingSent();
    }

    private function openTunnel(): JournalTunnel
    {
        $tunnel = $this->chosenTunnel('tunler');

        $this->openAt($tunnel, self::ADDRESS);

        return $tunnel->refresh();
    }

    private function check(JournalTunnel $tunnel): void
    {
        $this->app->make(Dispatcher::class)->dispatchSync(new CheckPublicAddress($tunnel->id));
    }

    private function shippedPage(): string
    {
        return File::get(base_path('.docker/web/artifact-view.html'));
    }
}
