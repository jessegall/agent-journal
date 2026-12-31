<?php

declare(strict_types=1);

namespace Domain\Metrics\Tests\Commands;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Metrics\Commands\MoveMetricsOfProject\MoveMetricsOfProjectCommand;
use Domain\Metrics\Exceptions\MetricRefused;
use Domain\Metrics\Tests\Support\SeedsMetrics;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Jobs\RemoveProjectLeftover;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MoveMetricsOfProjectCommand::class)]
final class MoveMetricsOfProjectTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsMetrics;

    public function test_a_project_with_metrics_is_deleted_by_a_user_that_says_where_they_go(): void
    {
        $this->actor();

        $stock = $this->workInProject('Stock');

        $this->store(['metric' => 'Visitors', 'value' => 3]);

        $shop = $this->workInProject();

        $this->store(['metric' => 'Visitors', 'value' => 98]);
        $this->store(['metric' => 'Orders', 'value' => 7]);

        Bus::fake([RemoveProjectLeftover::class]);

        $this->assertThrows(fn () => $this->deleteProject($shop->id), MetricRefused::class);
        $this->assertThrows(fn () => $this->deleteProject($shop->id, $stock->id), MetricRefused::class);

        $this->deleteProject($shop->id, ProjectRecords::NO_PROJECT);

        $this->assertTrue($this->metric('Orders')->project_id->isEmpty());
    }

    /**
     * @param  string  $projectId
     * @param  string|Option<string>  $destination
     * @return void
     */
    private function deleteProject(string $projectId, string|Option $destination = new None()): void
    {
        $this->dispatch(new DeleteProjectCommand($projectId, DeleteProjectData::new(destination: $destination)));
    }
}
