<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Enums\Icon;
use App\Http\Menus\PageMenu;
use App\Http\Screens\Attributes\ChildPlace;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\ChildScreenRegistry;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Http\Cards\StartedAgentsCard;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Chat\Http\Pages\ChatActivityPage;
use Domain\Chat\Http\Pages\ChatFileEditsPage;
use Domain\Chat\Http\Pages\ChatShowPage;
use Domain\Chat\Support\JournalToolWords;
use Domain\Chat\Support\ToolLabelReader;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsStarts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Chat\Support\DocksTasks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatShowPage::class)]
final class ChatShowPageOfDomainsTest extends EngineTestCase
{
    use DocksTasks;
    use SeedsAccounts;
    use SeedsDockItems;
    use SeedsInbox;
    use SeedsStarts;
    use SeedsToolCalls;
    use StartsBackgroundProcesses;

    public function test_a_docked_task_shows_only_above_the_message_box_of_its_chat(): void
    {
        $chatId = $this->dockChat();
        $item = $this->dockTask($chatId);

        $secondChatId = $this->openInbox('Second', [$this->current()->actor()])
            ->id;

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('dock.items.0.key', $item->id)
            ->where('dock.items.0.isPinned', false)
            ->where('dock.items.0.card.icon', Icon::Todos->value)
            ->where('dock.items.0.pin.method', 'post'));

        $this->get("/chats/{$secondChatId}")->assertInertia(
            fn (AssertableInertia $page) => $page->where('dock.items', []),
        );
    }

    public function test_the_bar_reads_how_the_agent_stands_once(): void
    {
        $actor = $this->actor();

        $participant = $this->dispatch(
            new CreateAgentCommand(
                $this->heldAccount(new ClaudeAccountProvider(), 'Claude'),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $chat = $this->openInbox('Talk', [$actor, $participant]);

        $this->get("/chats/{$chat->id}")->assertInertia(function (AssertableInertia $page): void {
            DB::flushQueryLog();

            DB::enableQueryLog();

            $page->reloadOnly(
                'agentBar',
                static fn (AssertableInertia $bar) => $bar->has('agentBar.agentActorId')->etc(),
            );

            DB::disableQueryLog();

            $frameReads = array_filter(
                DB::getQueryLog(),
                static fn (array $query): bool => str_contains($query['query'], 'from "actor_frames"'),
            );

            $this->assertCount(1, $frameReads);
        });
    }

    public function test_the_agent_menu_offers_its_providers_models_and_efforts(): void
    {
        $actor = $this->actor();

        $participant = $this->dispatch(
            new CreateAgentCommand(
                $this->heldAccount(new ClaudeAccountProvider(), 'Main'),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $chat = $this->openInbox('Talk', [$actor, $participant]);

        $modelCount = count(new ClaudeAccountProvider()->models()->all());

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('agentMenu.agent.settings', 2)
            ->has('agentMenu.agent.choices.accounts', 1)
            ->has('agentMenu.agent.choices.accounts.0.models', $modelCount)
            ->where('agentMenu.agent.choices.model', 'haiku')
            ->where('agentMenu.agent.choices.effort', 'low')
            ->where('agentMenu.agent.choices.saveHref', route('chats.agent.update', $chat->id)));
    }

    public function test_a_tool_mark_reads_in_the_words_of_its_owner(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);

        foreach (['mcp__journal__memories_create', 'mcp__journal__search', 'Bash', 'Frobnicate'] as $tool) {
            $data = CreateChatMarkData::new(ChatMarkType::Using, $tool);

            $this->dispatch(new CreateChatMarkCommand($chat->id, $data));
        }

        $labels = $this->domain(ToolLabelReader::class);

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.text', JournalToolWords::ofRequest('memories_create')->get())
            ->where('entries.items.1.text', __('chat.action_marks.journal'))
            ->where('entries.items.2.text', $labels->labelOf('Bash'))
            ->where('entries.items.3.text', __('chat.mark_summary.unknown_tool')));
    }

    public function test_the_chat_alone_opens_no_panel_and_offers_each_panel_at_its_address(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);
        $chatHref = route('chats.show', ['inbox' => $chat->id]);

        $this->get($chatHref)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('openPanel', null)
            ->where('panel.closeHref', $chatHref)
            ->has('panel.tabs', $this->panelTabCount())
            ->where('panel.tabs.0.href', route('chats.documents', ['inbox' => $chat->id]))
            ->where('panel.tabs', fn ($tabs): bool => collect($tabs)->pluck('key')->all() === [
                'documents',
                'reports',
                'tasks',
                'plans',
                'questions',
                'file-edits',
            ])
            ->where('cards', fn ($cards): bool => collect($cards)->pluck('key')->all() === [
                'subagents',
                'automations',
                'integrations',
                'settings',
            ])
            ->missing('items'));
    }

    public function test_a_chat_shown_alone_sends_its_closed_panel_with_the_first_tab_to_open(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);

        $this->get(route('chats.show', $chat->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('panel.openKey')
            ->where('panel.tabs.0.href', route('chats.documents', ['inbox' => $chat->id])));
    }

    public function test_a_chat_with_an_agent_offers_its_panels_as_tabs_and_in_the_page_menu(): void
    {
        $chat = $this->chatWithAgentOn(StreamJsonDriver::class)['chat'];
        $activityHref = route('chats.activity', ['inbox' => $chat]);
        $address = route('chats.show', $chat, false);
        $mark = 'page/'.rawurlencode($address);

        $this->get(route('chats.show', $chat))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('agentMenu.agent.name', 'Ada')
            ->where('agentMenu.label', __('chat.agent_bar.menu_label'))
            ->missing('agentMenu.panels')
            ->has('panel.tabs', $this->panelTabCount())
            ->missing('panel.heading'));

        $this->get(
            "{$address}?menuTarget={$mark}&menuOpening=first",
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('menuReply', fn (AssertableInertia $reload) => $reload
                ->where('menuReply.menu.key', PageMenu::KEY)
                ->where('menuReply.menu.groups.0.key', 'panels')
                ->has('menuReply.menu.groups.0.items', $this->panelTabCount())
                ->where('menuReply.menu.groups.0.items.5.label', ChildScreen::of(ChatFileEditsPage::class)->label())
                ->where('menuReply.menu.groups.1.key', 'cards')
                ->where('menuReply.menu.groups.1.items.0.label', ChildPlace::of(StartedAgentsCard::class)->label())));

        $this->get($activityHref)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', ChildScreen::of(ChatActivityPage::class)->key)
            ->where('panel.heading', ChildScreen::of(ChatActivityPage::class)->label())
            ->has('panel.tabs', $this->panelTabCount()));
    }

    public function test_a_chat_whose_agents_driver_needs_a_run_says_it_is_offline_until_a_run_is_active(): void
    {
        $terminalChat = $this->chatWithAgentOn(TerminalDriver::class);

        $headlessChat = $this->chatWithAgentOn(
            StreamJsonDriver::class,
            $this->heldAccount(new ClaudeAccountProvider(), 'Claude'),
        );

        $notice = __('terminals.chat_notice.offline');

        $command = __('terminals.chat_notice.command', ['chat' => $terminalChat['chat']]);

        $this->get("/chats/{$terminalChat['chat']}")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('layout.notice.text', $notice)
                ->where('layout.notice.command', $command)
                ->where('layout.notice.choice', null));

        $runId = $this->startChatRun($terminalChat['agent'], $terminalChat['chat']);

        $this->get("/chats/{$terminalChat['chat']}")
            ->assertInertia(fn (AssertableInertia $page) => $page->where('layout.notice', null));

        $this->dispatch(new EndDriverRunCommand($runId));

        $this->get("/chats/{$terminalChat['chat']}")
            ->assertInertia(fn (AssertableInertia $page) => $page->where('layout.notice.text', $notice));

        $this->get("/chats/{$headlessChat['chat']}")
            ->assertInertia(fn (AssertableInertia $page) => $page->where('layout.notice', null));
    }

    /**
     * A chat of the signed-in actor with an agent on the driver, and the agent's actor.
     *
     * @param  class-string<Driver>  $driver
     * @param  Option|string|null  $accountId
     * @return array{chat: string, agent: Actor}
     */
    private function chatWithAgentOn(string $driver, Option|string|null $accountId = null): array
    {
        $orCall = Option::ensure($accountId)->getOrCall($this->accountId(...));

        $participant = $this->dispatch(
            new CreateAgentCommand(
                $orCall,
                CreateAgentData::new(driver: $driver, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $members = [$this->current()->acting()->getOrCall($this->actor(...)), $participant];

        $chat = $this->openInbox('Talk', $members);

        return [
            'chat' => $chat->id,
            'agent' => $participant,
        ];
    }

    /**
     * How many tabs the enabled domains give the chat's panel.
     */
    private function panelTabCount(): int
    {
        return count($this->domain(ChildScreenRegistry::class)->tabsOf(ChatPanelPageLayout::class, ['inbox' => 'any']));
    }
}
