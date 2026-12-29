<?php

declare(strict_types=1);

namespace Tests\Engine\Health\Gauges;

use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Gauges\MemoryGauge;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesMachineFiles;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(MemoryGauge::class)]
final class MemoryGaugeTest extends EngineTestCase
{
    use WritesMachineFiles;
    use WritesUpdaterReports;

    public function test_it_reads_the_memory_in_use_by_what_it_belongs_to(): void
    {
        $this->writeMachine(16, 1);

        $this->writeServices([
            'agent-docker' => ['12.00%', '6GiB'],
            'app' => ['2.00%', '512MiB'],
            'web' => ['0.10%', '9MiB'],
        ]);

        $reading = $this->reading();

        $this->assertTrue($reading->isOverLimit());
        $this->assertSame(15.0 * 1024 ** 3, $reading->value);
        $this->assertSame(16.0 * 1024 ** 3, $reading->total->get());
        $this->assertSame(['System and apps', 'Agents', 'Journal'], array_column($reading->causes, 'name'));
        $this->assertSame(['8.5 GB', '6 GB', '0.5 GB'], array_column($reading->causes, 'value'));
    }

    public function test_the_groups_of_every_container_add_up_to_what_is_used(): void
    {
        $this->writeMachine(16, 2);

        $this->writeServices([
            'agent-docker' => ['1.00%', '2GiB'],
            'app' => ['1.00%', '1GiB'],
            'postgres' => ['1.00%', '1GiB'],
        ]);

        $this->writeOutsideContainers([
            'copy-test-php' => ['3GiB', '', '/home/ada/.local/share/journal/worktrees/one/shop,cache'],
            'copy-test-postgres' => ['2GiB', '', ''],
            'copy-web-1' => ['1GiB', '/home/ada/.local/share/journal/worktrees/two/shop', ''],
            'shop-app-1' => ['2GiB', '/home/ada/projects/shop', '/home/ada/projects/shop'],
            'bare' => ['1GiB', '', ''],
        ]);

        $causes = $this->reading()->causes;
        $taken = array_column($causes, 'value', 'name');

        $this->assertSame(['Tests', 'Agents', 'Other projects', 'Journal', 'System and apps'], array_column($causes, 'name'));

        $this->assertSame(
            [
                'Tests' => '5 GB',
                'Agents' => '3 GB',
                'Other projects' => '3 GB',
                'Journal' => '2 GB',
                'System and apps' => '1 GB',
            ],
            $taken,
        );

        $this->assertSame(14.0, array_sum(array_map(floatval(...), $taken)));
        $this->assertSame(['2'], array_column($causes[0]->facts, 'value'));
    }

    public function test_it_reads_the_memory_also_where_no_updater_reports(): void
    {
        $this->writeMachine(16, 8);

        $reading = $this->reading();

        $this->assertFalse($reading->isOverLimit());
        $this->assertSame([], $reading->causes);
        $this->assertTrue($reading->journalShare->isEmpty());
    }

    public function test_a_system_that_does_not_say_its_memory_gives_nothing(): void
    {
        config(['journal.machine_folder' => '/nowhere']);

        $this->assertTrue($this->app->make(MemoryGauge::class)->read()->isEmpty());
    }

    /**
     * What the gauge reads now.
     */
    private function reading(): HealthReading
    {
        return $this->app->make(MemoryGauge::class)->read()->get();
    }
}
