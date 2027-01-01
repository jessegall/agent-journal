<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Storage\Dto\StorageShare;
use App\Engine\Storage\Enums\StorageKind;
use App\Engine\Storage\Sources\DatabaseStorage;
use App\Engine\Storage\StorageReport;
use App\Http\Pages\Settings\StorageSettingsPage;
use Inertia\Testing\AssertableInertia;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StorageSettingsPage::class)]
final class StorageSettingsPageTest extends EngineTestCase
{
    public function test_the_page_shows_each_measured_kind_and_asks_docker_nothing(): void
    {
        $this->actingOwner();
        $docker = $this->unreachableDocker();
        $this->app->make(StorageReport::class)->record(DatabaseStorage::class, [
            StorageShare::measuredNow(StorageKind::Database, 3 * 1073741824),
            StorageShare::measuredNow(StorageKind::BuildCache, 1073741824, 1073741824),
        ]);

        $this->get(route('settings.storage'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('section.key', SettingGroup::Storage->value)
            ->where('sectionComponent.path', 'pages/settings/partials/Storage')
            ->where('storage.total', '4 GB')
            ->where('storage.cache', '1 GB of 20 GB')
            ->where('storage.warning', null)
            ->has('storage.rows', 2)
            ->where('storage.rows.0.kind', StorageKind::BuildCache->value)
            ->where('storage.rows.0.size', '1 GB · 25%')
            ->has('storage.rows.0.clear.href')
            ->where('storage.rows.1.clear', null)
            ->etc());

        $this->assertSame(0, $docker->usageReads + $docker->volumeMeasurements);
    }

    public function test_disk_shortage_shows_what_can_still_be_cleared(): void
    {
        $this->actingOwner();
        $report = $this->app->make(StorageReport::class);
        $report->recordDisk(new DiskSpace(1000, 50));
        $report->record(DatabaseStorage::class, [StorageShare::measuredNow(StorageKind::BuildCache, 1000, 500)]);

        $this->get(route('settings.storage'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('storage.warning', __('core.pages.settings.storage.low'))
            ->has('storage.rows.0.clear.href')
            ->etc());

        $report->record(DatabaseStorage::class, [StorageShare::measuredNow(StorageKind::BuildCache, 1000)]);

        $this->get(route('settings.storage'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('storage.warning', __('core.pages.settings.storage.short'))
            ->where('storage.rows.0.clear', null)
            ->etc());
    }

    public function test_before_the_first_measurement_it_lists_nothing(): void
    {
        $this->actingOwner();
        $this->unreachableDocker();

        $this->get(route('settings.storage'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('storage.rows', 0)
            ->etc());
    }

    public function test_someone_who_is_no_owner_is_refused(): void
    {
        $this->actor();

        $this->withExceptionHandling()->get(route('settings.storage'))->assertNotFound();
    }

    private function unreachableDocker(): SeenDocker
    {
        $docker = new SeenDocker();
        $docker->isUnreachable = true;

        $this->app->instance(DockerService::class, $docker);

        return $docker;
    }
}
