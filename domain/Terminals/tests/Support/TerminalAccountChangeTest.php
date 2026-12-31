<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Codex\TerminalDriver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Commands\TakeChosenAccount\TakeChosenAccountCommand;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Models\Agent;
use Domain\Terminals\Commands\OpenTerminalQuestion\OpenTerminalQuestionCommand;
use Domain\Terminals\Enums\AccountChangeWait;
use Domain\Terminals\Events\TerminalTurnCutOff;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\LocalAccounts;
use Domain\Terminals\Support\TerminalAccountChange;
use Domain\Terminals\Tests\Concerns\LinksFolders;
use Domain\Terminals\Tests\Concerns\SignsInOnMachines;
use Illuminate\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TerminalAccountChange::class)]
final class TerminalAccountChangeTest extends EngineTestCase
{
    use LinksFolders;
    use SignsInOnMachines;

    private const string TOKEN = 'a-terminal-token';

    private const string NEW_TOKEN = 'a-new-terminal-token';

    private const string HEADER = 'Journal-Change-Account';

    public function test_a_terminal_at_rest_starts_again_on_the_chosen_account_without_the_owners_yes(): void
    {
        $key = $this->openTerminal();
        $chat = TerminalChat::query()->sole();
        $accountId = $this->chooseAccount($chat);

        $given = $this->work('yes')->headers->get(self::HEADER);

        [$chatId, $code] = explode(':', (string) $given);

        $this->assertSame($chat->id, $chatId);

        $this->withToken(self::TOKEN)->post(route('terminals.end'))->assertNoContent();

        $continued = $this->withToken($key)->postJson(route('terminals.chats.continue', $chat->id), [
            'machine' => 'laptop',
            'restart' => $code,
        ])->assertOk();

        $this->withToken($key)->postJson(route('terminals.chats.reconnect', $chat->id), [
            'secret' => $continued->json('secret'),
            'version' => $continued->json('version'),
            'token_digest' => DriverRun::hashOf(self::NEW_TOKEN),
        ])->assertOk()->assertJsonStructure(['session', 'loginKey']);

        $agent = Agent::query()->sole();

        $this->assertSame([$accountId, 'sonnet'], [$agent->account_id, $agent->model->key()]);
        $this->assertSame(['sonnet', 'claude'], [
            $continued->json('values.model'),
            $continued->json('values.driver'),
        ]);
    }

    public function test_a_terminal_goes_on_with_the_program_of_another_provider_as_the_same_agent(): void
    {
        $key = $this->openTerminal();
        $chat = TerminalChat::query()->sole();
        $before = Agent::query()->sole();
        $codexId = $this->app->make(LocalAccounts::class)->idFor($chat->owner_id, new CodexAccountProvider());
        $data = SwitchAgentAccountData::new('gpt-6-luna', 'low');

        $this->dispatch(new SwitchAgentAccountCommand($before->id, $codexId, $data));

        $code = explode(':', (string) $this->work('yes')->headers->get(self::HEADER))[1];

        $this->withToken(self::TOKEN)->post(route('terminals.end'))->assertNoContent();

        $continued = $this->withToken($key)->postJson(route('terminals.chats.continue', $chat->id), [
            'machine' => 'laptop',
            'restart' => $code,
        ])->assertOk();

        $this->assertSame(['codex', 'gpt-6-luna'], [
            $continued->json('values.driver'),
            $continued->json('values.model'),
        ]);

        $after = Agent::query()->sole();

        $this->assertSame([$before->id, TerminalDriver::class], [$after->id, $after->driver]);
        $this->assertSame($chat->inbox_id, TerminalChat::query()->sole()->inbox_id);
    }

    public function test_a_code_works_once_and_without_it_the_owner_is_asked(): void
    {
        $key = $this->openTerminal();
        $chat = TerminalChat::query()->sole();

        $this->chooseAccount($chat);

        $code = explode(':', (string) $this->work('yes')->headers->get(self::HEADER))[1];

        $this->withToken(self::TOKEN)->post(route('terminals.end'))->assertNoContent();

        $address = route('terminals.chats.continue', $chat->id);

        $this->withToken($key)->postJson($address, ['machine' => 'a', 'restart' => $code])->assertOk();
        $this->assertTrue($chat->fresh()->is_continue_allowed);

        $this->withToken($key)->postJson($address, ['machine' => 'a', 'restart' => $code])->assertOk();
        $this->assertFalse($chat->fresh()->is_continue_allowed);
    }

    public function test_a_program_that_did_not_start_on_the_new_account_goes_back_to_the_old_one(): void
    {
        $key = $this->openTerminal();
        $chat = TerminalChat::query()->sole();
        $ownId = Agent::query()->sole()->account_id;

        $this->chooseAccount($chat);

        $code = explode(':', (string) $this->work('yes')->headers->get(self::HEADER))[1];

        $this->withToken(self::TOKEN)->post(route('terminals.end'))->assertHeaderMissing(self::HEADER);

        $continued = $this->withToken($key)->postJson(route('terminals.chats.continue', $chat->id), [
            'machine' => 'laptop',
            'restart' => $code,
        ]);

        $this->withToken($key)->postJson(route('terminals.chats.reconnect', $chat->id), [
            'secret' => $continued->json('secret'),
            'version' => $continued->json('version'),
            'token_digest' => DriverRun::hashOf(self::NEW_TOKEN),
        ])->assertOk();

        $this->withToken(self::NEW_TOKEN)
            ->post(route('terminals.end'), ['failure' => 'Work is signed out.'])
            ->assertNoContent()
            ->assertHeader(self::HEADER);

        $agent = Agent::query()->sole();

        $this->assertSame([$ownId, 'haiku'], [$agent->account_id, $agent->model->key()]);
    }

    public function test_a_refused_login_has_a_way_back_until_the_new_account_answered(): void
    {
        $this->openTerminal();

        $chat = TerminalChat::query()->sole();
        $agentId = Agent::query()->sole()->id;

        $this->chooseAccount($chat);
        $this->dispatch(new TakeChosenAccountCommand($agentId));

        // Claude reports its start and the prompt before the account answers.
        $this->receive($chat, 'SessionStart', ['source' => 'resume']);
        $this->receive($chat, 'UserPromptSubmit', ['prompt' => 'Go on.', 'permission_mode' => 'default']);

        $this->signRefusedLogin()->assertHeader('Journal-Way-Back', 'yes');

        $this->receive($chat, 'PostToolUse', ['tool_name' => 'Read', 'tool_input' => [], 'tool_response' => []]);

        $this->signRefusedLogin()->assertHeaderMissing('Journal-Way-Back');
    }

    public function test_an_agent_whose_turn_the_refused_login_cut_off_goes_on_after_it_went_back(): void
    {
        $this->openTerminal();

        $chat = TerminalChat::query()->sole();

        $this->chooseAccount($chat);
        $this->dispatch(new TakeChosenAccountCommand(Agent::query()->sole()->id));
        $this->receive($chat, 'UserPromptSubmit', ['prompt' => 'Go on.', 'permission_mode' => 'default']);

        $this->recordEvents();

        $this->withToken(self::TOKEN)
            ->post(route('terminals.end'), ['failure' => 'Work refused the sign-in.'])
            ->assertHeader(self::HEADER);

        $this->assertRaised(TerminalTurnCutOff::class);
    }

    public function test_a_guessed_code_asks_the_owner(): void
    {
        $key = $this->openTerminal();
        $chat = TerminalChat::query()->sole();

        $this->chooseAccount($chat);
        $this->work('yes')->assertHeader(self::HEADER);
        $this->withToken(self::TOKEN)->post(route('terminals.end'))->assertNoContent();

        $continue = ['machine' => 'a', 'restart' => 'a-guess'];

        $this->withToken($key)->postJson(route('terminals.chats.continue', $chat->id), $continue)->assertOk();
        $this->assertFalse($chat->fresh()->is_continue_allowed);
    }

    public function test_the_chat_keeps_what_the_change_waits_for(): void
    {
        $this->openTerminal();
        $chat = TerminalChat::query()->sole();

        $this->chooseAccount($chat);
        $this->assertWaitsFor(AccountChangeWait::Turn);

        $this->work('typing')->assertHeaderMissing(self::HEADER);
        $this->assertWaitsFor(AccountChangeWait::Typing);

        $this->work()->assertHeaderMissing(self::HEADER);
        $this->assertWaitsFor(AccountChangeWait::Reopening);

        $this->dispatch(new OpenTerminalQuestionCommand($chat->id, 'Which one?'));

        $this->work('yes')->assertHeaderMissing(self::HEADER);
        $this->assertWaitsFor(AccountChangeWait::Question);
    }

    public function test_only_a_chosen_account_ends_the_program_of_a_terminal(): void
    {
        $this->openTerminal();

        $this->work('yes')->assertHeaderMissing(self::HEADER);

        $chat = TerminalChat::query()->sole();
        $agent = Agent::query()->sole();

        $this->chooseAccount($chat);

        $own = SwitchAgentAccountData::new($agent->model->key(), $agent->effort->key());

        $this->dispatch(new SwitchAgentAccountCommand($agent->id, $agent->account_id, $own));

        $this->work('yes')->assertHeaderMissing(self::HEADER);
        $this->assertTrue(TerminalChat::query()->sole()->account_change_wait->isEmpty());
    }

    /**
     * The key of a linked folder with an open Claude terminal on the machine's own login.
     */
    private function openTerminal(): string
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->withToken($key)->postJson('/terminal/sessions', [
            'command' => 'claude',
            'name' => 'Grace',
            'model' => 'haiku',
            'effort' => 'low',
            'token_digest' => DriverRun::hashOf(self::TOKEN),
            'start' => 'a1b2c3',
        ])->assertOk();

        return $key;
    }

    /**
     * Chooses an account of the journal for the agent of the chat, and gives its id.
     */
    private function chooseAccount(TerminalChat $chat): string
    {
        $accountId = $this->claudeAccount('Work');
        $agent = Agent::query()->forActorId($chat->agent_actor_id)->sole();
        $data = SwitchAgentAccountData::new('sonnet', 'high');

        $this->dispatch(new SwitchAgentAccountCommand($agent->id, $accountId, $data));

        return $accountId;
    }

    /**
     * What the waiter of the terminal gets, with what it says of starting again; nothing for an older one.
     */
    private function work(string ...$restarts): TestResponse
    {
        $headers = array_fill_keys(array_slice(['Journal-Restarts'], 0, count($restarts)), $restarts[0] ?? '');

        return $this->withToken(self::TOKEN)->post('/hooks/journal/processes', [], $headers)->assertSuccessful();
    }

    /**
     * A call of the driver in the terminal of the chat.
     *
     * @param  TerminalChat  $chat
     * @param  string  $hook
     * @param  array<string, mixed>  $payload
     */
    private function receive(TerminalChat $chat, string $hook, array $payload): void
    {
        $call = new HookCall($hook, $payload, ToolType::Other);

        $this->dispatch(new ReceiveHookCallCommand($chat->fresh()->driver_run_id, $call));
    }

    /**
     * What the terminal gets when its driver shows that the login is refused.
     */
    private function signRefusedLogin(): TestResponse
    {
        return $this->withToken(self::TOKEN)
            ->post('/terminal/sessions/sign', [], ['Journal-Login-Refused' => 'yes'])
            ->assertSuccessful();
    }

    private function assertWaitsFor(AccountChangeWait $wait): void
    {
        $this->assertSame($wait, TerminalChat::query()->sole()->account_change_wait->get());
    }
}
