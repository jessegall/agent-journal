<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Codex\Effort;
use App\Drivers\Codex\Model;
use App\Engine\Drivers\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Controllers\CreateChatController;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\InboxesStore;

#[Tests(CreateChatController::class)]
final class CreateChatControllerTest extends EngineTestCase
{
    private const string LABEL = 'Fix the login';

    private const string ACCOUNT = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    public function test_a_new_chat_starts_an_agent_on_the_chosen_account_model_and_effort_and_opens(): void
    {
        config(['journal.accounts.root' => storage_path('framework/testing/accounts-'.uniqid())]);
        $viewer = $this->actor();

        $data = CreateAccountData::from([
            'provider' => new CodexAccountProvider(),
            'label' => 'Work',
            'secret' => 'an-api-key',
        ]);

        $this->dispatch(new CreateAccountCommand(self::ACCOUNT, $data));

        $response = $this->post('/chats', [
            'label' => self::LABEL,
            'account' => self::ACCOUNT,
            'model' => 'gpt-6-luna',
            'effort' => 'high',
        ]);

        $chat = $this->domain(InboxesStore::class)->forActor($viewer)->first();
        $agent = Agent::query()->first();
        $response->assertRedirect(route('chats.show', $chat->id));
        $this->assertSame(self::LABEL, $chat->label);
        $this->assertEqualsCanonicalizing([$viewer->getKey(), $agent->actor_id], $chat->memberActorIds());

        $this->assertSame([
            new CodexAccountProvider()->agentDriver(),
            Model::Luna,
            Effort::High,
        ], [
            $agent->driver,
            $agent->model,
            $agent->effort,
        ]);
    }
}
