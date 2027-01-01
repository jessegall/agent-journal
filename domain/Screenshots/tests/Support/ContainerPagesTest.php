<?php

declare(strict_types=1);

namespace Domain\Screenshots\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\ContainerSummary;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Screenshots\Mcp\Tools\CreateScreenshotsTool;
use Domain\Screenshots\Support\ContainerPages;
use Illuminate\Support\Facades\Storage;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ContainerPages::class)]
final class ContainerPagesTest extends EngineTestCase
{
    use FakesBrowser;
    use SeedsAccounts;
    use SeedsInbox;

    public function test_an_address_is_pictured_on_the_network_of_the_agents_own_container(): void
    {
        Storage::fake('uploads');
        $this->fakeBrowser();

        $agent = $this->agentInChat();

        $this->runningContainers = [
            $this->container('other', 'somebody-else'),
            $this->container('mine', $agent->actorId()),
        ];

        $this->picture($agent, 'http://localhost:5173/?token=secret')
            ->assertHasNoErrors()
            ->assertSee(['page-wide-light'])
            ->assertDontSee('secret');

        $this->assertCount(1, $this->gateStarts);
        $this->assertCount(1, $this->browserRuns);
        $gate = $this->gateStarts[0];
        $browser = $this->browserRuns[0]->start;
        $this->assertSame('mine', $gate->networkOf->get());
        $this->assertTrue($gate->isIsolated);
        $this->assertTrue($browser->networkOf->isEmpty());
        $this->assertTrue($browser->isOffline);
        $this->assertTrue($browser->isIsolated);
        $this->assertSame($gate->mounts[1]->source->get(), $browser->mounts[1]->source->get());
        $this->assertSame($gate->mounts[1]->subpath->get(), $browser->mounts[1]->subpath->get());
        $this->assertSame('/gate', $gate->mounts[1]->target);
        $this->assertSame('/gate', $browser->mounts[1]->target);
        $this->assertFalse($gate->mounts[1]->isReadOnly);
        $this->assertTrue($browser->mounts[1]->isReadOnly);
        $this->assertSame('http://localhost:5173/?token=secret', $this->browserShots[0]['address']);
    }

    public function test_an_agent_without_a_container_and_another_kind_of_address_are_refused(): void
    {
        $this->fakeBrowser();

        $agent = $this->agentInChat();

        $this->picture($agent, 'http://localhost:5173')
            ->assertHasErrors([__('screenshots.mcp.tools.create.refused.no_container')]);
        $this->picture($agent, 'file:///etc/passwd')
            ->assertHasErrors([__('screenshots.mcp.tools.create.refused.address')]);

        $this->assertSame([], $this->browserRuns);
        $this->assertSame([], $this->gateStarts);
    }

    private function agentInChat(): Actor
    {
        $agent = $this->agentActor();
        $this->workInRun($agent, $this->openInbox('Chat', $agent)->id);

        return $agent;
    }

    private function picture(Actor $agent, string $address): TestResponse
    {
        return $this->asActor($agent, static fn (): TestResponse => JournalServer::tool(
            CreateScreenshotsTool::class,
            ['address' => $address],
        ));
    }

    private function container(string $id, string $actorId): ContainerSummary
    {
        $labels = [ContainerStart::ACTOR_LABEL => $actorId];

        return new ContainerSummary(
            $id,
            ["/{$id}"],
            'journal-agent',
            'running',
            'Up',
            0,
            $labels,
        );
    }
}
