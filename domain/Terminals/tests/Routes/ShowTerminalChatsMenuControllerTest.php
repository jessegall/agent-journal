<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\RenameInbox\RenameInboxCommand;
use Domain\Core\Inboxes\Data\RenameInboxData;
use Domain\Terminals\Http\Controllers\ShowTerminalChatsMenuController;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\LinksFolders;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowTerminalChatsMenuController::class)]
final class ShowTerminalChatsMenuControllerTest extends EngineTestCase
{
    use LinksFolders;

    private const string CHATS_ADDRESS = '/terminal/menus/v1/chats';

    public function test_the_folders_conversations_show_newest_first_and_an_open_one_says_so(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->startChat($key, 'first-token', 'Grace', 'a1b2c3');
        $this->withToken('first-token')->post(route('terminals.end'))->assertNoContent();
        $this->travel(1)->minutes();
        $this->startChat($key, 'second-token', 'Ada', 'd4e5f6');

        $screen = $this->withToken($key)->getJson(self::CHATS_ADDRESS)->assertOk();

        $items = $screen->json('sections.1.items');
        $openChat = TerminalChat::query()->withStartCode('d4e5f6')->firstOrFail();

        $this->assertSame('chats', $screen->json('key'));
        $this->assertSame(['Ada', 'Grace'], array_column($items, 'label'));
        $this->assertSame($openChat->id, $items[0]['key']);
        $this->assertSame(__('terminals.menus.chats.open_elsewhere'), $items[0]['detail']);
    }

    public function test_a_conversation_named_after_its_project_shows_the_name_of_its_agent(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->startChat($key, 'first-token', 'Grace', 'a1b2c3');

        $chat = TerminalChat::query()->sole();
        $projectName = DB::table('projects')->where('id', $chat->project_id)->value('name');

        $this->dispatch(new RenameInboxCommand($chat->inbox_id, RenameInboxData::new($projectName)));

        $name = DB::table('agents')->where('actor_id', $chat->agent_actor_id)->value('name');
        $items = $this->withToken($key)->getJson(self::CHATS_ADDRESS)->json('sections.1.items');

        $this->assertNotSame($projectName, $name);
        $this->assertSame([$name], array_column($items, 'label'));
    }

    public function test_conversations_with_the_same_name_have_the_name_of_their_agent_beside_it(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->startChat($key, 'first-token', 'Fix the login', 'a1b2c3');
        $this->startChat($key, 'second-token', 'Fix the login', 'd4e5f6');
        $this->startChat($key, 'third-token', 'Release', 'g7h8i9');

        $items = $this->withToken($key)->getJson(self::CHATS_ADDRESS)->assertOk()->json('sections.1.items');
        $labels = array_column($items, 'label', 'key');

        $this->assertNotSame($this->agentNameIn('a1b2c3'), $this->agentNameIn('d4e5f6'));

        $this->assertEquals([
            $this->chatOf('a1b2c3')->id => "Fix the login · {$this->agentNameIn('a1b2c3')}",
            $this->chatOf('d4e5f6')->id => "Fix the login · {$this->agentNameIn('d4e5f6')}",
            $this->chatOf('g7h8i9')->id => 'Release',
        ], $labels);
    }

    public function test_a_conversation_whose_chat_was_deleted_leaves_the_others_on_the_list(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->startChat($key, 'first-token', 'Grace', 'a1b2c3');
        $this->startChat($key, 'second-token', 'Ada', 'd4e5f6');

        $deleted = TerminalChat::query()->withStartCode('a1b2c3')->firstOrFail();

        $this->dispatch(new DeleteInboxCommand($deleted->inbox_id));

        $items = $this->withToken($key)->getJson(self::CHATS_ADDRESS)->assertOk()->json('sections.1.items');

        $this->assertSame(['Ada'], array_column($items, 'label'));
    }

    public function test_a_conversation_whose_agent_was_deleted_leaves_the_others_on_the_list(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->startChat($key, 'first-token', 'Grace', 'a1b2c3');
        $this->startChat($key, 'second-token', 'Ada', 'd4e5f6');

        $chat = TerminalChat::query()->withStartCode('a1b2c3')->firstOrFail();
        $agent = Agent::query()->forActorIds([$chat->agent_actor_id])->sole();

        $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new(true)));

        $items = $this->withToken($key)->getJson(self::CHATS_ADDRESS)->assertOk()->json('sections.1.items');

        $this->assertSame(['Ada'], array_column($items, 'label'));
    }

    public function test_a_conversation_whose_terminal_went_quiet_is_no_longer_open_elsewhere(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->startChat($key, 'first-token', 'Grace', 'a1b2c3');

        $this->travel(TerminalChat::QUIET_MINUTES + 1)->minutes();

        $items = $this->withToken($key)->getJson(self::CHATS_ADDRESS)->assertOk()->json('sections.1.items');

        $this->assertNotSame(__('terminals.menus.chats.open_elsewhere'), $items[0]['detail']);
    }

    public function test_the_time_of_a_conversation_is_that_of_the_terminals_machine(): void
    {
        $this->travelTo('2026-12-14 23:30:00');

        $key = $this->linkedFolderKey($this->actor());

        $this->startChat($key, 'first-token', 'Grace', 'a1b2c3');

        $this->withToken('first-token')->post(route('terminals.end'))->assertNoContent();

        $this->assertSame(
            __('terminals.menus.chats.today', ['time' => '00:30']),
            $this->lineIn($key, 'Europe/Amsterdam'),
        );

        $this->assertSame(__('terminals.menus.chats.today', ['time' => '18:30']), $this->lineIn($key, '-0500'));
        $this->assertSame(__('terminals.menus.chats.today', ['time' => '23:30']), $this->lineIn($key, 'Mars/Olympus'));
    }

    public function test_a_named_driver_shows_only_the_conversations_on_it(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->startChat($key, 'first-token', 'Grace', 'a1b2c3');

        $codexChats = $this->withToken($key)
            ->getJson(self::CHATS_ADDRESS.'?driver=codex')
            ->assertOk()
            ->json('sections.1.items');

        $claudeChats = $this->withToken($key)
            ->getJson(self::CHATS_ADDRESS.'?driver=claude')
            ->assertOk()
            ->json('sections.1.items');

        $this->assertSame(['Grace'], array_column($codexChats, 'label'));
        $this->assertSame([], array_column($claudeChats ?? [], 'label'));
    }

    public function test_more_conversations_read_their_agents_and_accounts_at_once(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->startChat($key, 'first-token', 'Grace', 'a1b2c3');

        // The first read builds what the worker keeps for later requests, so the count is taken from the second.
        $this->queriesOfScreen($key);
        $queriesOfOne = $this->queriesOfScreen($key);

        $this->startChat($key, 'second-token', 'Ada', 'd4e5f6');
        $this->startChat($key, 'third-token', 'Lin', 'g7h8i9');

        $this->assertSame($queriesOfOne, $this->queriesOfScreen($key));
    }

    public function test_a_key_no_folder_holds_is_refused(): void
    {
        $this->withExceptionHandling();

        $this->withToken(str_repeat('0', 64))->getJson(self::CHATS_ADDRESS)->assertUnauthorized();
    }

    /**
     * The chat that was started with the code.
     */
    private function chatOf(string $startCode): TerminalChat
    {
        return TerminalChat::query()->withStartCode($startCode)->firstOrFail();
    }

    /**
     * The name of the agent of the chat that was started with the code.
     */
    private function agentNameIn(string $startCode): string
    {
        return DB::table('agents')->where('actor_id', $this->chatOf($startCode)->agent_actor_id)->value('name');
    }

    /**
     * Starts a chat of the folder with the agent named, its driver calling with the token.
     */
    private function startChat(string $key, string $token, string $name, string $startCode): void
    {
        $chat = [
            'command' => 'codex',
            'name' => $name,
            'model' => 'gpt-6-luna',
            'effort' => 'high',
            'token_digest' => DriverRun::hashOf($token),
            'start' => $startCode,
        ];

        $this->withToken($key)->postJson('/terminal/sessions', $chat)->assertOk();
    }

    /**
     * How many queries reading the folder's conversations screen takes.
     */
    private function queriesOfScreen(string $key): int
    {
        DB::flushQueryLog();

        DB::enableQueryLog();

        $this->withToken($key)->getJson(self::CHATS_ADDRESS)->assertOk();

        $queries = DB::getQueryLog();

        DB::disableQueryLog();

        return count($queries);
    }

    /**
     * When the folder's newest conversation was last used, as a terminal in the time zone reads it.
     */
    private function lineIn(string $key, string $timeZone): string
    {
        $screen = $this->withToken($key)->getJson(self::CHATS_ADDRESS, ['Journal-Time-Zone' => $timeZone])->assertOk();

        return $screen->json('sections.1.items.0.detail');
    }
}
