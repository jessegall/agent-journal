<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Codex\Effort;
use App\Drivers\Codex\Model;
use App\Engine\Drivers\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\InboxesStore;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use PhpOption\None;

#[Tests(CreateChatCommand::class)]
final class CreateChatTest extends EngineTestCase
{
    private const string ACCOUNT = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    private const string LABEL = 'Fix the login';

    public function test_a_chat_is_an_agent_on_the_chosen_account_and_an_inbox_between_the_actor_and_it(): void
    {
        $viewer = $this->actor();
        $this->account();
        $data = CreateChatData::from(['label' => self::LABEL, 'model' => 'gpt-6-luna', 'effort' => 'high']);

        $created = $this->dispatch(new CreateChatCommand($viewer->getKey(), self::ACCOUNT, $data, None::create()));

        $chat = $this->domain(InboxesStore::class)->findOrFail($created->id);
        $agent = Agent::query()->firstOrFail();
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

    public function test_a_chat_on_an_unknown_account_is_refused_and_creates_nothing(): void
    {
        $data = CreateChatData::from(['label' => self::LABEL, 'model' => 'gpt-6-luna', 'effort' => 'high']);

        $this->assertThrows(fn () => $this->dispatch(new CreateChatCommand($this->actor()->getKey(), self::ACCOUNT, $data, None::create())), ModelNotFoundException::class);

        $this->assertDatabaseCount('agents', 0);
        $this->assertDatabaseCount('inboxes', 0);
    }

    private function account(): void
    {
        config(['journal.accounts.root' => storage_path('framework/testing/accounts-'.uniqid())]);

        $data = CreateAccountData::from([
            'provider' => new CodexAccountProvider(),
            'label' => 'Work',
            'secret' => 'an-api-key',
        ]);

        $this->dispatch(new CreateAccountCommand(self::ACCOUNT, $data));
    }
}
