<?php

declare(strict_types=1);

namespace Tests\Agents;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Accounts\Commands\DeleteAccount\DeleteAccountCommand;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Support\AgentsWithoutAccount;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentsWithoutAccount::class)]
final class AgentsWithoutAccountTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * @return iterable<string, array{string}>
     */
    public static function pages(): iterable
    {
        yield 'the chat of the agent' => ['/chats/{chat}'];

        yield 'a new chat' => ['/chats/new'];

        yield 'the chats' => ['/chats'];

        yield 'the projects' => ['/projects'];

        yield 'the documents' => ['/documents'];

        yield 'the tasks' => ['/tasks'];

        yield 'the agents' => ['/agents'];

        yield 'the accounts' => ['/accounts'];
    }

    #[DataProvider('pages')]
    public function test_every_page_opens_after_the_last_account_of_an_agent_was_deleted(string $path): void
    {
        $actor = $this->actor();
        $accountId = $this->ownAccount(new ClaudeAccountProvider(), 'Claude');

        $agent = $this->dispatch(new CreateAgentCommand(
            $accountId,
            CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
        ));

        $chat = $this->openInbox('Talk', [$actor, $agent]);

        $this->dispatch(new DeleteAccountCommand($accountId));

        $this->assertTrue($this->app->make(AgentsWithoutAccount::class)->query()->exists());

        $this->get(str_replace('{chat}', $chat->id, $path))->assertOk();
    }
}
