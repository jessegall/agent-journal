<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Pages\ChatSubagentsPage;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Actors\Contracts\ActorsApi;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Inertia\Testing\AssertableInertia;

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
            ->where('layout.panel.openKey', ChatSubagentsPage::key())
            ->has('items.items', 0)
            ->has('items.pager'));
    }

    public function test_the_native_children_started_in_the_chat_are_listed_newest_first(): void
    {
        [$chatId, $runId] = $this->hostInChat();

        $this->play($runId, 'claude', 'subagent start', 'first');
        $this->play($runId, 'claude', 'subagent start', 'second');

        $newest = $this->domain(AgentsApi::class)
            ->findMany(AgentFilters::startedIn(InboxSubject::of($chatId))->limit(1))
            ->firstOrFail();

        $this->get(route('chats.subagents', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items.items', 2)
            ->where('items.items.0.label', $newest->familyLabel)
            ->where('items.items.0.line', __('chat.pages.subagents.native_line')));
    }

    public function test_twenty_six_children_take_two_pages(): void
    {
        [$chatId, $runId] = $this->hostInChat();

        foreach (range(1, 26) as $child) {
            $this->play($runId, 'claude', 'subagent start', "child-{$child}");
        }

        $this->get(route('chats.subagents', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items.items', 25)
            ->where('items.pager.lastPage', 2));

        $this->get(route('chats.subagents', [
            'inbox' => $chatId,
            'page' => 2,
        ]))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items.items', 1));
    }

    /**
     * A chat of the signed-in user and a host agent, with a run of the host's program about the chat.
     *
     * @return array{string, string}
     */
    private function hostInChat(): array
    {
        $actor = $this->actor();
        $host = $this->host();
        $hostActor = $this->domain(ActorsApi::class)->findOrFail($host->actorId);

        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor, $hostActor]);

        return [$chat->id, $this->startChatRun($hostActor, $chat->id)];
    }
}
