<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Support\JoinLink;
use Illuminate\Contracts\Routing\UrlGenerator;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(JoinLink::class)]
final class JoinLinkTest extends EngineTestCase
{
    use WritesUpdaterReports;

    #[TestWith(['http://localhost:54700', 'https://journal.local/join/'])]
    #[TestWith(['http://journal.example.com', 'http://journal.example.com/join/'])]
    public function test_a_link_starts_where_others_reach_the_journal(string $opened, string $start): void
    {
        $this->openHomeNetworkAt('https://journal.local');
        $this->app->make(UrlGenerator::class)->useOrigin($opened);

        $this->assertStringStartsWith($start, $this->app->make(JoinLink::class)->to($this->newActor()));
    }

    public function test_a_link_stays_local_while_the_home_network_is_closed(): void
    {
        $this->reportFolder();
        $this->app->make(UrlGenerator::class)->useOrigin('http://localhost:54700');

        $link = $this->app->make(JoinLink::class)->to($this->newActor());

        $this->assertStringStartsWith('http://localhost:54700/join/', $link);
    }
}
