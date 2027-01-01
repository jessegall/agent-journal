<?php

declare(strict_types=1);

namespace Tests\Engine\Sharing;

use App\Engine\Sharing\Commands\EndTunnelSharedLinks\EndTunnelSharedLinksCommand;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsSharedLinks;

#[TestSubject(EndTunnelSharedLinksCommand::class)]
final class EndTunnelSharedLinksTest extends EngineTestCase
{
    use SeedsSharedLinks;

    public function test_it_ends_the_links_of_the_tunnel_and_leaves_those_of_the_own_address(): void
    {
        $own = $this->seededLink((string) Str::ulid(), ['key_digest' => str_repeat('1', 64)]);
        $tunnelled = $this->seededLink((string) Str::ulid(), [], ['door' => 'tunnel']);

        $this->dispatch(new EndTunnelSharedLinksCommand());

        $this->assertLinkOpen($own['link']);
        $this->assertLinkEnded($tunnelled['link'], 'address_left');
    }
}
