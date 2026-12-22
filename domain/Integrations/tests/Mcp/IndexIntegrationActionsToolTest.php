<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Actions\OfferedAction;
use Domain\Integrations\Actions\OfferedActionReader;
use Domain\Integrations\Mcp\Tools\IndexIntegrationActionsTool;
use Domain\Integrations\Mcp\Tools\IndexIntegrationsTool;
use Domain\Integrations\Tests\Support\SeedsServices;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(IndexIntegrationActionsTool::class)]
final class IndexIntegrationActionsToolTest extends EngineTestCase
{
    use SeedsServices;

    public function test_an_agent_finds_only_what_its_own_profile_offers(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->newActor());
        $reader = $this->newActor();
        $writer = $this->newActor();

        $this->offer($reader, reads: [$this->nameOf($account, 'forecast')]);
        $this->offer($writer, prepares: [$this->nameOf($account, 'createAlert')]);

        $this->asActor($reader, fn () => JournalServer::tool(IndexIntegrationActionsTool::class)
            ->assertSee('"external":true')
            ->assertSee('forecast')
            ->assertSee('"needsApproval":false')
            ->assertDontSee('createAlert'));

        $this->asActor($writer, fn () => JournalServer::tool(IndexIntegrationActionsTool::class, ['words' => 'alert'])
            ->assertSee('createAlert')
            ->assertSee('"needsApproval":true')
            ->assertDontSee('forecast'));
    }

    public function test_an_agent_finds_the_actions_of_its_chats_owner_without_a_profile_naming_them(): void
    {
        $this->fakeSecrets();
        $starter = $this->newActor();
        $agent = $this->newActor();
        $joiner = $this->newActor();
        $owned = $this->weatherAccount($starter);
        $joined = $this->weatherAccount($joiner);
        $this->weatherAccount($this->newActor());
        $this->offer($agent, reads: []);

        $inboxes = $this->domain(InboxesApi::class);
        $inboxes->createFor($starter, 'Weather', [$agent, $joiner, $starter]);

        $this->asActor($agent, fn () => JournalServer::tool(IndexIntegrationActionsTool::class)
            ->assertSee('forecast')
            ->assertSee('createAlert')
            ->assertSee('"needsApproval":true')
            ->assertSee('"needsApproval":false'));
        $this->asActor($agent, fn () => JournalServer::tool(IndexIntegrationsTool::class)
            ->assertSee('Weather · For '.$starter->name())
            ->assertSee($owned->id)
            ->assertDontSee($joined->id));

        $offered = $this->app->make(OfferedActionReader::class)->all($agent->actorId());
        $this->assertNotEmpty($offered);
        $this->assertSame([$owned->id], array_values(array_unique(array_map(
            static fn (OfferedAction $offer): string => $offer->accountId,
            $offered,
        ))));
    }

    public function test_an_agent_without_a_profile_or_with_the_tool_refused_finds_nothing(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->newActor());
        $refused = $this->newActor();

        $this->offer($refused, reads: [$this->nameOf($account, 'forecast')], access: [
            'journalTools' => ['tasks_index'],
        ]);

        foreach ([$refused, $this->newActor()] as $agent) {
            $this->asActor($agent, fn () => JournalServer::tool(IndexIntegrationActionsTool::class)
                ->assertSee('"found":0'));
        }
    }
}
