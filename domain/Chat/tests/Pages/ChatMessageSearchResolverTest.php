<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use Domain\Chat\Http\Resolvers\ChatMessageSearchResolver;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatMessageSearchResolver::class)]
final class ChatMessageSearchResolverTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_search_gives_the_messages_of_the_chat_that_hold_the_words_the_newest_first(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Stock', [$actor]);
        $other = $this->openInbox('Garden', [$actor]);
        $inboxes = $this->domain(InboxesApi::class);

        $inboxes->send($chat->id, 'The Stock List is ready');
        $inboxes->send($chat->id, 'Nothing to see');
        $inboxes->send($chat->id, 'Another stock list came in');
        $inboxes->send($other->id, 'The stock list of the garden');

        $this->get("/chats/{$chat->id}?find=stock+list")->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('messageSearch')
            ->reloadOnly('messageSearch', fn (AssertableInertia $reload) => $reload
                ->where('messageSearch.words', 'stock list')
                ->where('messageSearch.isCut', false)
                ->has('messageSearch.hits', 2)
                ->where('messageSearch.hits.0.writer', $actor->name())));
    }

    public function test_a_search_without_words_gives_nothing(): void
    {
        $chat = $this->openInbox('Stock', [$this->actor()]);

        $this->domain(InboxesApi::class)->send($chat->id, 'The stock list is ready');

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('messageSearch', fn (AssertableInertia $reload) => $reload->has('messageSearch.hits', 0)));
    }
}
