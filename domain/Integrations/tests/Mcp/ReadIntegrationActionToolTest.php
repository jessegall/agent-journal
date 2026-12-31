<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Mcp\Tools\ReadIntegrationActionTool;
use Domain\Integrations\Tests\Support\OffersActions;
use Domain\Integrations\Tests\Support\SeedsServices;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadIntegrationActionTool::class)]
final class ReadIntegrationActionToolTest extends EngineTestCase
{
    use OffersActions;
    use SeedsServices;

    public function test_it_gives_what_the_action_takes_and_says_the_same_of_every_action_that_is_not_offered(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->newActor());
        $agent = $this->newActor();
        $forecast = $this->nameOf($account, 'forecast');

        $this->offer($agent, reads: [$forecast]);

        $this->workForOwnerOf($account, $agent);

        $this->asActor($agent, function () use ($account, $forecast): void {
            JournalServer::tool(ReadIntegrationActionTool::class, ['action' => $forecast])
                ->assertHasNoErrors()
                ->assertSee('"required":["city"]')
                ->assertSee("{\"external\":true,\"action\":\"{$forecast}\",\"service\":\"Weather\",\"label\":")
                ->assertSee(',"needsApproval":false,"input":{"type":"object"')
                ->assertDontSee(self::WEATHER_KEY);

            foreach ([$this->nameOf($account, 'createAlert'), "{$account->id}/2/forecast", 'nothing'] as $other) {
                JournalServer::tool(ReadIntegrationActionTool::class, ['action' => $other])
                    ->assertHasErrors([ActionRefused::unavailable()->getMessage()]);
            }
        });
    }
}
