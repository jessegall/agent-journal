<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Drivers\Codex;
use App\Drivers\Codex\TerminalDriver;
use Domain\Chat\Http\Controllers\UpdateChatAgentController;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(UpdateChatAgentController::class)]
final class UpdateChatAgentControllerTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_agent_goes_on_with_the_chosen_account_model_and_effort(): void
    {
        $user = $this->actor();
        $agent = $this->agentOn($this->codexAccount('First'));
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user, $agent]);
        $second = $this->codexAccount('Second');

        $this->post(route('chats.agent.update', $chat->id), [
            'account' => $second,
            'model' => Codex\Model::Sol->key(),
            'effort' => Codex\Effort::High->key(),
        ])->assertRedirect();

        $changed = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors([$agent->actorId()]))->first();

        $this->assertSame($second, $changed->accountId);
        $this->assertSame(Codex\Model::Sol, $changed->model);
        $this->assertSame(Codex\Effort::High, $changed->effort);
    }

    public function test_an_agent_in_a_terminal_changes_on_its_own_account_and_an_unknown_one_is_refused(): void
    {
        $user = $this->actor();
        $accountId = $this->codexAccount('First');
        $data = CreateAgentData::new(driver: TerminalDriver::class, model: 'gpt-6-luna', effort: 'low');
        $terminalAgent = $this->dispatch(new CreateAgentCommand($accountId, $data));
        $agent = $this->agentOn($accountId);
        $inboxes = $this->domain(InboxesApi::class);
        $terminalChat = $inboxes->create(label: 'Terminal', members: [$user, $terminalAgent]);
        $chat = $inboxes->create(label: 'Talk', members: [$user, $agent]);

        $choices = [
            'account' => $accountId,
            'model' => 'gpt-6-luna',
            'effort' => 'high',
        ];

        $this->withExceptionHandling();

        $this->post(route('chats.agent.update', $terminalChat->id), $choices)->assertRedirect();

        $ofTerminal = AgentFilters::forActors([$terminalAgent->actorId()]);
        $changed = $this->domain(AgentsApi::class)->findMany($ofTerminal)->first();

        $this->assertSame(TerminalDriver::class, $changed->driver);
        $this->assertSame(Codex\Effort::High, $changed->effort);

        $this->post(route('chats.agent.update', $chat->id), [
            ...$choices,
            'account' => 'missing',
        ])->assertNotFound();
    }
}
