<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use App\Engine\Sharing\Models\SharedLinkLease;
use Domain\JournalLinks\Support\SharedPageTunnelLinks;
use Domain\JournalLinks\Support\TunnelAddressDependents;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsSharedLinks;

#[TestSubject(SharedPageTunnelLinks::class)]
final class SharedPageTunnelLinksTest extends EngineTestCase
{
    use SeedsSharedLinks;

    public function test_it_counts_pauses_and_ends_the_shared_pages_of_the_tunnel_alone(): void
    {
        $this->leaseShared();
        $own = $this->seededLink((string) Str::ulid(), ['key_digest' => str_repeat('1', 64)]);
        $tunnelled = $this->seededLink((string) Str::ulid(), [], ['door' => 'tunnel']);
        $links = $this->app->make(SharedPageTunnelLinks::class);

        $this->assertSame(1, $links->count());
        $this->assertSame(1, $this->app->make(TunnelAddressDependents::class)->count());

        $links->pause();
        $this->assertSame(1, SharedLinkLease::query()->running()->count(), 'the own address stays leased');

        $links->end();
        $this->assertLinkOpen($own['link']);
        $this->assertLinkEnded($tunnelled['link'], 'address_left');
    }
}
