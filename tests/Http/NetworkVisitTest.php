<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Support\NetworkVisit;
use Illuminate\Contracts\Routing\UrlGenerator;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(NetworkVisit::class)]
final class NetworkVisitTest extends EngineTestCase
{
    use WritesUpdaterReports;

    #[TestWith(['https://journal.local', true])]
    #[TestWith(['http://localhost:54700', false])]
    #[TestWith(['https://journal.example.com', false])]
    public function test_a_page_opened_at_the_address_of_the_home_network_comes_from_there(string $opened, bool $isFrom): void
    {
        $this->openHomeNetworkAt('https://journal.local');
        $this->app->make(UrlGenerator::class)->useOrigin($opened);

        $this->assertSame($isFrom, $this->app->make(NetworkVisit::class)->isFromNetwork());
    }

    public function test_nothing_comes_from_a_home_network_that_is_closed(): void
    {
        $this->reportFolder();
        $this->app->make(UrlGenerator::class)->useOrigin('https://journal.local');

        $this->assertFalse($this->app->make(NetworkVisit::class)->isFromNetwork());
    }
}
