<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Resolvers\WindowConversationsResolver;
use Domain\Chat\Tests\Support\OpensChatWindows;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WindowConversationsResolver::class)]
final class WindowConversationsResolverTest extends EngineTestCase
{
    use OpensChatWindows;
    use SeedsInbox;

    public function test_two_chats_each_give_their_own_conversation_in_one_read(): void
    {
        $this->actor();
        [$first, $firstMessage] = $this->chatWithMessage('One');
        [$second, $secondMessage] = $this->chatWithMessage('Other');

        $response = $this->tabValues("openConversations.{$first->id},openConversations.{$second->id}");
        $conversations = $response['props']['openConversations'];

        $this->assertSame('One', $conversations[$first->id]['conversation']['title']);
        $this->assertSame('Other', $conversations[$second->id]['conversation']['title']);
        $this->assertSame([$firstMessage->id], array_column($conversations[$first->id]['entries']['items'], 'id'));
        $this->assertSame([$secondMessage->id], array_column($conversations[$second->id]['entries']['items'], 'id'));
        $this->assertArrayHasKey("openConversations.{$first->id}.newestEntries", $response['liveProps']);
        $this->assertArrayHasKey("openConversations.{$second->id}.entries", $response['scrollProps']);
    }

    public function test_it_has_every_value_the_page_of_the_chat_has_of_its_conversation(): void
    {
        $this->actor();
        [$chat] = $this->chatWithMessage('One');

        $page = $this->get(route('chats.show', $chat->id))->viewData('page')['props'];
        $conversation = $this->tabValues("openConversations.{$chat->id}")['props']['openConversations'][$chat->id];

        // The page starts without the states its entries hold already, and without the older cards of its dock.
        $this->assertSame(
            ['childStates', 'dockOverflow'],
            array_values(array_diff(array_keys($conversation), array_keys($page))),
        );
        $this->assertEquals($page['conversation'], $conversation['conversation']);
        $this->assertEquals($page['agentBar'], $conversation['agentBar']);
    }

    public function test_a_read_of_one_value_brings_that_value_alone(): void
    {
        $this->actor();
        [$chat] = $this->chatWithMessage('One');

        $response = $this->tabValues("openConversations.{$chat->id}.dock");

        $this->assertSame(['dock'], array_keys($response['props']['openConversations'][$chat->id]));
    }

    public function test_a_conversation_named_whole_and_in_part_comes_whole(): void
    {
        $this->actor();
        [$chat] = $this->chatWithMessage('One');

        $name = "openConversations.{$chat->id}";
        $conversation = $this->tabValues("{$name}.dock,{$name}")['props']['openConversations'][$chat->id];

        $this->assertArrayHasKey('entries', $conversation);
    }

    public function test_each_chat_is_read_from_how_far_the_tab_holds_it(): void
    {
        $this->actor();
        [$first] = $this->chatWithMessage('One');
        [$second] = $this->chatWithMessage('Other');

        $this->travel(1)->minutes();

        $names = "openConversations.{$first->id}.newestEntries,openConversations.{$second->id}.newestEntries";
        $held = $this->tabValues($names)['props']['openConversations'];
        $cursors = array_column(array_column($held, 'newestEntries'), 'changeCursor');

        $sent = $this->domain(InboxesApi::class)->send($second->id, 'A new one.');

        $changed = $this->tabValues($names, headers: [ChatRequest::CHANGE_CURSOR_HEADER => implode(',', $cursors)]);
        $conversations = $changed['props']['openConversations'];

        $this->assertSame([], $conversations[$first->id]['newestEntries']['items']);
        $this->assertSame([$sent->id], array_column($conversations[$second->id]['newestEntries']['items'], 'id'));
    }

    public function test_a_chat_of_others_is_null(): void
    {
        // The first user owns the journal, and reads along in every chat.
        $owner = $this->newActor();

        $this->actor();

        $hidden = $this->openInbox('Of others', [$owner]);

        $response = $this->tabValues("openConversations.{$hidden->id}");

        $this->assertSame([$hidden->id => null], $response['props']['openConversations']);
    }

    /**
     * A chat of the viewer with one message in it.
     *
     * @param  string  $label
     * @return array{InboxContract, MessageHeader}
     */
    private function chatWithMessage(string $label): array
    {
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox($label, [$this->current()->actor()]);

        return [$chat, $inboxes->send($chat->id, "A message in {$label}.")];
    }
}
