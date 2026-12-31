<?php

declare(strict_types=1);

namespace Domain\Metrics\Tests\Search;

use App\Engine\Records\RecordReference;
use App\Mcp\JournalServer;
use App\Mcp\Tools\SearchTool;
use App\Mcp\Tools\ShareRecordTool;
use App\Mcp\Tools\TransferRecordTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Metrics\Mcp\Tools\StoreMetricTool;
use Domain\Metrics\Search\MetricSearchSource;
use Domain\Metrics\Tests\Support\SeedsMetrics;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MetricSearchSource::class)]
final class MetricSearchSourceTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsMetrics;

    public function test_a_metric_is_found_by_nearly_its_name_and_shared_and_handed_over(): void
    {
        $user = $this->actor();

        $this->workInProject();

        $owner = $this->agentActor();
        $other = $this->agentActor();

        $this->asActor($owner, fn () => $this->store(['metric' => 'Queries', 'unit' => 'queries', 'value' => 1]));

        $reference = new RecordReference('metric', $this->metric('Queries')->id)->toText();
        $search = ['type' => 'metric', 'words' => 'query count', 'owner' => 'all'];
        $mine = ['type' => 'metric', 'words' => 'quer'];

        $this->asActor($other, function () use ($search, $mine, $reference): void {
            JournalServer::tool(SearchTool::class, $search)->assertSee($reference)->assertSee('Webshop');
            JournalServer::tool(SearchTool::class, $mine)->assertDontSee($reference);
            JournalServer::tool(StoreMetricTool::class, ['metric' => $reference, 'value' => 2])->assertHasErrors();
        });

        $this->asActor($owner, fn () => JournalServer::tool(ShareRecordTool::class, [
            'record' => $reference,
            'with' => $other->actorId(),
        ])->assertHasNoErrors());

        $this->asActor($other, fn () => JournalServer::tool(SearchTool::class, $mine)->assertSee($reference));

        $this->asActor($owner, fn () => JournalServer::tool(TransferRecordTool::class, [
            'record' => $reference,
            'to' => $other->actorId(),
        ])->assertHasNoErrors());

        $this->asActor($other, fn () => $this->store(['metric' => $reference, 'value' => 2]));

        $this->assertSame($other->actorId(), $this->metric('Queries')->actor_id);
        $this->assertNotSame($user->actorId(), $this->metric('Queries')->actor_id);
    }
}
