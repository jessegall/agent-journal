<?php

declare(strict_types=1);

namespace Tests\Engine\Sharing;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Sharing\Models\SharedLinkLease;
use App\Engine\Sharing\PublicLinks;
use App\Engine\Sharing\SharedLinkLeaseKeeper;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SharedLinkLeaseKeeper::class)]
final class SharedLinkLeaseKeeperTest extends EngineTestCase
{
    public function test_it_leases_a_public_name_with_the_types_that_can_be_shared_and_closes_when_stopped(): void
    {
        config(['app.url' => 'https://journal.example.com']);
        $this->dispatch(new UpdateSettingCommand(PublicLinks::ON_SETTING, true));

        $keeper = $this->app->make(SharedLinkLeaseKeeper::class);

        $keeper->run();

        $lease = SharedLinkLease::query()->running()->sole();

        $this->assertSame('https://journal.example.com', $lease->origin);
        $this->assertContains('document', $lease->types);

        $keeper->stop();

        $this->assertSame(0, SharedLinkLease::query()->running()->count());
    }

    public function test_it_closes_the_open_pages_once_public_links_go_off(): void
    {
        config(['app.url' => 'https://journal.example.com']);
        $this->dispatch(new UpdateSettingCommand(PublicLinks::ON_SETTING, true));
        $this->app->make(SharedLinkLeaseKeeper::class)->run();

        $this->dispatch(new UpdateSettingCommand(PublicLinks::ON_SETTING, false));
        $this->app->make(SharedLinkLeaseKeeper::class)->run();

        $this->assertSame(0, SharedLinkLease::query()->running()->count());
    }

    public function test_it_leases_nothing_while_public_links_are_off(): void
    {
        config(['app.url' => 'https://journal.example.com']);

        $this->app->make(SharedLinkLeaseKeeper::class)->run();

        $this->assertDatabaseCount('shared_link_lease', 0);
    }

    public function test_it_leases_nothing_without_a_public_address(): void
    {
        config(['app.url' => 'http://localhost']);
        $this->dispatch(new UpdateSettingCommand(PublicLinks::ON_SETTING, true));

        $this->app->make(SharedLinkLeaseKeeper::class)->run();

        $this->assertDatabaseCount('shared_link_lease', 0);
    }
}
