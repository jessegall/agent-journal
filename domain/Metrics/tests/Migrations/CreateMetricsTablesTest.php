<?php

declare(strict_types=1);

namespace Domain\Metrics\Tests\Migrations;

use Domain\Metrics\Tests\Support\SeedsMetrics;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Metrics/database/migrations/2027_03_23_100000_create_metrics_tables.php')]
final class CreateMetricsTablesTest extends EngineTestCase
{
    use SeedsMetrics;

    public function test_an_upgrade_of_a_journal_with_projects_keeps_numbers_from_then_on(): void
    {
        $this->actor();
        $this->workInProject();

        Schema::drop('metric_point_changes');
        Schema::drop('metric_points');
        Schema::drop('metrics');

        $migration = require base_path('domain/Metrics/database/migrations/2027_03_23_100000_create_metrics_tables.php');

        $migration->up();

        (require base_path('domain/Metrics/database/migrations/2027_03_23_110000_create_metric_point_changes_table.php'))->up();

        $this->store(['metric' => 'Visitors', 'value' => 98]);

        $this->assertSame(1, $this->metric('Visitors')->points()->count());
    }
}
