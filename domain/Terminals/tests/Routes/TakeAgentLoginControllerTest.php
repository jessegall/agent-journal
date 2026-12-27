<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\RelayDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Commands\DeleteAccount\DeleteAccountCommand;
use App\Engine\Drivers\Accounts\Commands\ShareAccount\ShareAccountCommand;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Terminals\Data\TerminalAgentStartData;
use Domain\Terminals\Http\Controllers\TakeAgentLoginController;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Domain\Terminals\Tests\Support\AssignedChild;
use Illuminate\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TakeAgentLoginController::class)]
final class TakeAgentLoginControllerTest extends EngineTestCase
{
    use DispatchesLocalAgents;
    use SeedsAccounts;

    /**
     * A setup token in the shape of a real one.
     */
    private const string TOKEN = 'sk-ant-oat01-FAKEFAKEFAKEFAKE_fake-0001';

    public function test_a_child_works_on_the_newest_account_with_a_token_and_its_launcher_gets_that_token(): void
    {
        $parent = $this->startedParent();
        $accountId = $this->claudeAccount('Work');
        $this->claudeAccount('Renewed by its driver', ['refreshToken' => 'renews-it']);

        $receipt = $this->claudeDispatchedBy($parent);
        $agent = Agent::query()->findOrFail($receipt->agentId);
        $start = $this->startsAt($parent, ['logins' => 1])[0];

        $this->assertSame([$accountId, RelayDriver::class], [$agent->account_id, $agent->driver]);
        $this->assertTrue($agent->isLocal());

        $login = $this->requestLogin($start)->assertOk();

        $this->assertSame(self::TOKEN, $login->json('token'));
        $this->assertStringContainsString('Work', $login->json('refusal'));
        $this->assertStringContainsString('no-store', (string) $login->headers->get('Cache-Control'));
    }

    public function test_the_token_of_the_run_alone_which_the_shell_of_the_child_has_gets_nothing(): void
    {
        $parent = $this->startedParent();
        $this->claudeAccount('Work');
        $this->claudeDispatchedBy($parent);

        $first = $this->startsAt($parent, ['logins' => 1])[0];

        $this->claudeDispatchedBy($parent, 'Grace');

        $second = $this->startsAt($parent, ['logins' => 1])[0];

        foreach (['', 'a-guess', $second->loginKey->get()] as $key) {
            $refused = $this->withToken($first->token)->post(route('terminals.login'), ['key' => $key]);

            $refused->assertForbidden();
            $this->assertSame('', $refused->getContent());
        }
    }

    public function test_without_an_account_the_child_stays_on_the_users_own_login(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->claudeDispatchedBy($parent);
        $start = $this->startsAt($parent, ['logins' => 1])[0];

        $this->assertTrue(Agent::query()->findOrFail($receipt->agentId)->account->isLocal());
        $this->requestLogin($start)->assertNoContent();
    }

    public function test_an_account_the_owner_of_the_chat_may_not_use_is_never_chosen(): void
    {
        $parent = $this->startedParent();
        $other = $this->newActor();
        $accountId = $this->asActor($other, fn (): string => $this->claudeAccount('Private'));

        $this->shareAs($other, $accountId, false);

        $receipt = $this->claudeDispatchedBy($parent);

        $this->assertTrue(Agent::query()->findOrFail($receipt->agentId)->account->isLocal());
        $this->requestLogin($this->startsAt($parent, ['logins' => 1])[0])->assertNoContent();
    }

    public function test_an_account_that_is_no_longer_shared_gives_no_token_and_says_why(): void
    {
        $parent = $this->startedParent();
        $other = $this->newActor();
        $accountId = $this->asActor($other, fn (): string => $this->claudeAccount('Shared'));

        $this->claudeDispatchedBy($parent);
        $start = $this->startsAt($parent, ['logins' => 1])[0];

        $this->assertSame(self::TOKEN, $this->requestLogin($start)->json('token'));

        $this->shareAs($other, $accountId, false);

        $login = $this->requestLogin($start)->assertOk();

        $this->assertNull($login->json('token'));
        $this->assertStringContainsString('Shared', $login->json('refusal'));
    }

    public function test_an_account_whose_login_is_gone_gives_no_token_and_says_why(): void
    {
        $parent = $this->startedParent();
        $accountId = $this->claudeAccount('Work');
        $this->claudeDispatchedBy($parent);
        $start = $this->startsAt($parent, ['logins' => 1])[0];

        $this->app->make(LoginFileWriter::class)->erase($accountId, new ClaudeAccountProvider());

        $this->assertNull($this->requestLogin($start)->json('token'));

        $this->dispatch(new DeleteAccountCommand($accountId));

        $gone = $this->requestLogin($start)->assertOk();

        $this->assertNull($gone->json('token'));
        $this->assertNotSame('', $gone->json('refusal'));
    }

    public function test_an_older_terminal_starts_the_child_on_the_users_own_login_as_it_did(): void
    {
        $parent = $this->startedParent();
        $this->claudeAccount('Work');
        $receipt = $this->claudeDispatchedBy($parent);

        $this->startsAt($parent, []);

        $agent = Agent::query()->findOrFail($receipt->agentId);

        $this->assertTrue($agent->account->isLocal());
        $this->assertSame([$parent->owner_id, RelayDriver::class], [$agent->account->owner_actor_id, $agent->driver]);
        $this->assertSame('haiku', $agent->model->key());
    }

    /**
     * A Claude account of the acting user whose login holds the token, by its id.
     *
     * @param  string  $label
     * @param  array<string, string>  $login
     * @return string
     */
    private function claudeAccount(string $label, array $login = []): string
    {
        $provider = new ClaudeAccountProvider();
        $accountId = $this->heldAccount($provider, $label);
        $signIn = ['accessToken' => self::TOKEN, 'refreshToken' => null, ...$login];

        $this->app->make(LoginFileWriter::class)->write(
            $accountId,
            $provider,
            json_encode(['claudeAiOauth' => $signIn], JSON_THROW_ON_ERROR),
        );

        return $accountId;
    }

    /**
     * Lets everyone run agents on the account of another user, or its owner alone.
     */
    private function shareAs(Actor $owner, string $accountId, bool $isAllowed): void
    {
        $this->asActor($owner, fn (): mixed => $this->dispatch(new ShareAccountCommand($accountId, $isAllowed)));
    }

    /**
     * Dispatches a Claude child agent of the parent.
     */
    private function claudeDispatchedBy(TerminalChat $parent, string $role = 'Ada'): AssignedChild
    {
        return $this->dispatchedBy($parent, provider: new ClaudeAccountProvider(), model: 'haiku', role: $role);
    }

    /**
     * What the terminal of the parent starts, as it takes its child agents with the values.
     *
     * @param  TerminalChat  $parent
     * @param  array<string, int>  $values
     * @return list<TerminalAgentStartData>
     */
    private function startsAt(TerminalChat $parent, array $values): array
    {
        $taken = $this->withToken('a-terminal-token')->post(route('terminals.subagents'), $values)->assertOk();

        return array_map(TerminalAgentStartData::from(...), $taken->json('subagents'));
    }

    /**
     * The response to the launcher of the child agent, which requests its login before a turn.
     */
    private function requestLogin(TerminalAgentStartData $start): TestResponse
    {
        return $this->withToken($start->token)->post(route('terminals.login'), ['key' => $start->loginKey->get()]);
    }
}
