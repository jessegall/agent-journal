<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Drivers\Codex\AppServerDriver;
use App\Drivers\Codex\Model;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Http\Enums\IconStatus;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Http\Pages\ChatSubagentsPage;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\Enums\SubagentStatus;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ChatSubagentsPage::class)]
final class ChatSubagentsPageTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsToolCalls;

    public function test_a_chat_without_subagents_shows_one_empty_notice(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor]);

        $this->get(
            route('chats.subagents', ['inbox' => $chat->id]),
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', ChildScreen::of(ChatSubagentsPage::class)->key)
            ->has('items.items', 0)
            ->has('items.pager'));
    }

    public function test_the_native_children_stand_in_the_group_of_their_status_with_the_sort_of_tool_they_use_now(): void
    {
        [$chatId, $runId] = $this->hostInChat();

        $this->play($runId, 'claude', 'subagent start', 'done');
        $this->play($runId, 'claude', 'subagent stop', 'done');
        $this->play($runId, 'claude', 'subagent launch');
        $this->play($runId, 'claude', 'subagent start', 'busy');
        $this->play($runId, 'claude', 'subagent tool call', 'busy');

        $this->get(route('chats.subagents', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items.items', 2)
            ->where('items.items.0.label', static fn (string $name): bool => $name !== self::RECORDED_TITLE)
            ->where('items.items.0.aside', self::RECORDED_TITLE)
            ->where('items.items.0.line', __('chat.pages.subagents.now.read'))
            ->where('items.items.0.iconStatus', IconStatus::Working)
            ->where('items.items.0.mark.isDashed', false)
            ->where('items.items.0.group.key', SubagentStatus::Running->value)
            ->where('items.items.1.line', SubagentStatus::Finished->label())
            ->where('items.items.1.group.key', SubagentStatus::Finished->value)
            ->where('items.items.1.group.isFolded', true));
    }

    public function test_a_child_shows_the_mark_of_its_driver_and_the_model_it_was_asked_to_run_on(): void
    {
        [$chatId, $runId] = $this->hostInChat();

        $this->play($runId, 'claude', 'subagent launch', changes: ['tool_input' => ['model' => Model::Luna->value]]);
        $this->play($runId, 'claude', 'subagent start');

        $driver = $this->app->make(DriverRegistry::class)->markOf(AppServerDriver::class)->label;

        $this->get(route('chats.subagents', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('items.items.0.mark.driver.label', $driver)
            ->where('items.items.0.line', __('chat.agent_bar.thinking_label'))
            ->where('items.items.0.noteLine', static fn (string $runsOn): bool => str_contains(
                $runsOn,
                Model::Luna->label(),
            )));
    }

    public function test_a_child_whose_session_ended_first_is_interrupted(): void
    {
        [$chatId, $runId] = $this->hostInChat();

        $this->play($runId, 'claude', 'subagent start');

        $this->dispatch(new EndDriverRunCommand($runId));

        $this->get(route('chats.subagents', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('items.items.0.mark.isDashed', true)
            ->where('items.items.0.group.key', SubagentStatus::Interrupted->value));
    }

    /**
     * A chat of the signed-in user and a host agent, with a run of the host's driver about the chat.
     *
     * @return array{string, string}
     */
    private function hostInChat(): array
    {
        $actor = $this->actor();
        $host = $this->host();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor, $host]);

        return [$chat->id, $this->startChatRun($host, $chat->id)];
    }
}
