<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Mcp\Tools\IndexArtifactsTool;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IndexArtifactsTool::class)]
final class IndexArtifactsToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsArtifacts;

    public function test_an_agent_lists_only_what_it_may_read_and_filters_by_type(): void
    {
        $this->actor();
        $agent = $this->agentActor();
        $other = $this->agentActor();

        $this->artifactOf($agent, 'Checkout');
        $this->artifactOf($agent, 'Sales', ArtifactType::Report);
        $this->artifactOf($other, 'Harbour secrets');

        $all = $this->asActor($agent, fn (): TestResponse => JournalServer::tool(IndexArtifactsTool::class, [
            'owner' => 'all',
        ]));

        $all->assertSee(['Checkout', 'Sales', '"total":2'])->assertDontSee('Harbour secrets');

        $this->asActor($agent, fn (): TestResponse => JournalServer::tool(IndexArtifactsTool::class, [
            'filter' => 'reports',
        ]))->assertSee(['Sales', '"total":1'])->assertDontSee('Checkout');
    }
}
