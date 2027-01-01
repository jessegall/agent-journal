<?php

declare(strict_types=1);

namespace Tests\Engine\Storage;

use App\Engine\Actors\JournalActor;
use App\Engine\Actors\Models\Actor;
use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Storage\DiskWatch;
use App\Engine\Storage\Gauges\DiskSpaceGauge;
use App\Engine\Storage\StorageReport;
use Domain\Notifications\Models\Notification;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(DiskSpaceGauge::class)]
final class DiskSpaceGaugeTest extends EngineTestCase
{
    private const int GIGABYTE = 1073741824;

    public function test_a_disk_with_room_counts_for_nothing(): void
    {
        $this->disk(500, 60);

        $this->assertSame(0.0, $this->app->make(DiskSpaceGauge::class)->read()->get()->value);
    }

    public function test_a_small_disk_is_low_under_a_tenth_and_a_large_one_under_ten_gigabytes(): void
    {
        $this->disk(40, 5);
        $this->assertSame(0.0, $this->value());

        $this->disk(500, 9);
        $this->assertSame(1.0, $this->value());
    }

    #[WritesRecords('the journal actor can only be installed by a migration')]
    public function test_a_low_disk_is_told_once_until_it_has_room_again(): void
    {
        $now = now();
        Actor::query()->insertOrIgnore([
            'id' => JournalActor::ID,
            'name' => 'Journal',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->actingOwner();
        $this->disk(500, 2);

        $this->look();
        $this->look();

        $this->assertSame(1, Notification::query()->count());

        $this->disk(500, 60);
        $this->look();
        $this->travel(1)->minutes();
        $this->disk(500, 2);
        $this->look();

        $this->assertSame(2, Notification::query()->count());
    }

    private function value(): float
    {
        return (float) $this->app->make(DiskSpaceGauge::class)->read()->get()->value;
    }

    private function look(): void
    {
        $this->app->make(DiskWatch::class)->look();
    }

    private function disk(int $total, int $free): void
    {
        $this->app->make(StorageReport::class)->recordDisk(
            new DiskSpace($total * self::GIGABYTE, $free * self::GIGABYTE),
        );
    }
}
