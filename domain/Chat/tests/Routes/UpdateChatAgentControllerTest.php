<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex;
use App\Drivers\Codex\TerminalDriver;
use Domain\Chat\Http\Controllers\UpdateChatAgentController;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateChatAgentController::class)]
final class UpdateChatAgentControllerTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_the_agent_goes_on_with_the_chosen_account_model_and_effort(): void
    {
        $user = $this->actor();
        $agent = $this->agentOn($this->codexAccount('First'));
        $chat = $this->openInbox('Talk', [$user, $agent]);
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
        $terminalChat = $this->openInbox('Terminal', [$user, $terminalAgent]);
        $chat = $this->openInbox('Talk', [$user, $agent]);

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

    public function test_an_agent_goes_on_with_another_provider_as_the_same_agent(): void
    {
        $user = $this->actor();
        $agent = $this->agentOn($this->codexAccount('First'));
        $chat = $this->openInbox('Talk', [$user, $agent]);
        $claudeId = $this->heldAccount(new ClaudeAccountProvider(), 'Second');

        $this->post(route('chats.agent.update', $chat->id), [
            'account' => $claudeId,
            'model' => 'sonnet',
            'effort' => 'high',
        ])->assertRedirect();

        $changed = $this->domain(AgentsApi::class)->findOrFailById($agent->id);

        $this->assertSame([$claudeId, StreamJsonDriver::class], [$changed->accountId, $changed->driver]);
        $this->assertSame($agent->actorId(), $changed->actorId);
    }

    public function test_a_missing_choice_is_refused(): void
    {
        $user = $this->actor();
        $accountId = $this->codexAccount('First');
        $agent = $this->agentOn($accountId);
        $chat = $this->openInbox('Talk', [$user, $agent]);

        $this->withExceptionHandling()
            ->from("/chats/{$chat->id}")
            ->post(route('chats.agent.update', $chat->id), [
                'account' => $accountId,
                'model' => Codex\Model::Sol->key(),
            ])
            ->assertSessionHasErrors('effort');
    }
}
