<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Integrations\Mcp\Tools\ReadIntegrationDefinitionTool;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadIntegrationDefinitionTool::class)]
final class ReadIntegrationDefinitionToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsChanges;

    public function test_an_agent_reads_how_the_integration_of_its_user_is_set_up_and_never_the_key(): void
    {
        $this->startChat();
        $this->workInRun($this->agent, $this->chatId);

        $this->read(['integration' => $this->account->id])
            ->assertHasNoErrors()
            ->assertSee('"signIn":"a token"')
            ->assertSee('"actions":["forecast","createAlert"]')
            ->assertDontSee(self::WEATHER_KEY);

        $this->read([
            'integration' => $this->account->id,
            'actions' => ['forecast'],
        ])
            ->assertHasNoErrors()
            ->assertSee('"operationId":"forecast"')
            ->assertDontSee('"operationId":"createAlert"')
            ->assertDontSee(self::WEATHER_KEY);
    }

    public function test_an_unknown_action_is_named_and_the_keys_can_be_read_further(): void
    {
        $this->startChat();
        $this->workInRun($this->agent, $this->chatId);

        $this->read([
            'integration' => $this->account->id,
            'actions' => ['gone'],
        ])->assertHasErrors([__('integrations.mcp.tools.read_definition.unknown', ['keys' => 'gone'])]);

        $this->read([
            'integration' => $this->account->id,
            'from' => 1,
        ])->assertSee('"actions":["createAlert"]');
    }

    public function test_the_integration_of_another_user_is_not_found(): void
    {
        $this->startChat();
        $this->workInRun($this->agent, $this->chatId);

        $other = $this->weatherAccount($this->newActor());

        $this->asActor($this->agentActor(), fn () => JournalServer::tool(
            ReadIntegrationDefinitionTool::class,
            ['integration' => $other->id],
        )->assertHasErrors([__('core.policy.unavailable')]));

        $this->read(['integration' => $other->id])->assertHasNoErrors();
    }

    /**
     * What the agent of the chat reads.
     *
     * @param  array<string, mixed>  $arguments
     * @return TestResponse
     */
    private function read(array $arguments): TestResponse
    {
        return $this->asActor($this->agent, static fn (): TestResponse => JournalServer::tool(
            ReadIntegrationDefinitionTool::class,
            $arguments,
        ));
    }
}
