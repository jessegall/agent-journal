<?php

declare(strict_types=1);

namespace Domain\Metrics\Tests\Mcp;

use App\Mcp\JournalServer;
use App\Mcp\Tools\ConfirmTool;
use Domain\Core\Agents\Tests\Support\AssertsRecordOwners;
use Domain\Metrics\Mcp\Tools\DeleteMetricPointTool;
use Domain\Metrics\Tests\Support\SeedsMetrics;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteMetricPointTool::class)]
final class DeleteMetricPointToolTest extends EngineTestCase
{
    use AssertsRecordOwners;
    use SeedsMetrics;

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_it_asks_before_it_deletes(bool $usesReference): void
    {
        $this->actor();
        $this->workInProject();
        $this->store(['metric' => 'Visitors', 'value' => 98]);

        $metric = $this->metric('Visitors');
        $point = $this->pointsOf($metric)->sole();
        $confirmationId = (string) Str::freezeUlids();
        $name = $usesReference ? "metric:{$metric->id}" : $metric->name;

        JournalServer::tool(DeleteMetricPointTool::class, [
            'metric' => $name,
            'point' => $point->id,
            'version' => 1,
        ])->assertHasNoErrors()->assertSee($confirmationId);

        Str::createUlidsNormally();

        $this->assertCount(1, $this->pointsOf($metric));

        JournalServer::tool(ConfirmTool::class, ['id' => $confirmationId, 'answer' => 'Yes, it was a test number.'])
            ->assertHasNoErrors();

        $this->assertCount(0, $this->pointsOf($metric));
    }

    public function test_its_owner_the_agents_above_it_and_users_may_delete_it(): void
    {
        $this->assertOnlyForOwners(DeleteMetricPointTool::class, function (): array {
            $this->workInProject(uniqid('Shop '));

            $name = 'Visitors '.uniqid();

            $this->store(['metric' => $name, 'value' => 98]);

            $metric = $this->metric($name);

            return ['metric' => "metric:{$metric->id}", 'point' => $this->pointsOf($metric)->sole()->id, 'version' => 1];
        });
    }
}
