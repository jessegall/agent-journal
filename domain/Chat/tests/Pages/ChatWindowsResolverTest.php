<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use Domain\Chat\Http\Resolvers\ChatWindowsResolver;
use Domain\Chat\Tests\Support\OpensChatWindows;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatWindowsResolver::class)]
final class ChatWindowsResolverTest extends EngineTestCase
{
    use OpensChatWindows;
    use SeedsInbox;

    public function test_a_chat_gives_its_name_and_how_the_newest_unread_message_starts(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $viewer = $this->actor();
        $other = $this->newActor();

        $chat = $this->openInbox('Webshop stock', [$viewer, $other]);

        $this->asActor($other, static fn (): MessageHeader => $inboxes->send($chat->id, 'The first one.'));
        $this->asActor($other, static fn (): MessageHeader => $inboxes->send($chat->id, 'All tests pass.'));

        $response = $this->tabValues("openChats.{$chat->id}");
        $shown = $response['props']['openChats'][$chat->id];

        $this->assertSame('Webshop stock', $shown['label']);
        $this->assertSame(2, $shown['count']);
        $this->assertSame('All tests pass.', $shown['newWords']);
        $this->assertArrayHasKey("openChats.{$chat->id}", $response['liveProps']);
    }

    public function test_a_chat_of_others_opens_and_one_that_is_gone_is_null(): void
    {
        $other = $this->newActor();

        $this->actor();

        $hidden = $this->openInbox('Of others', [$other]);
        $gone = '01JAAAAAAAAAAAAAAAAAAAAAAA';

        $response = $this->tabValues("openChats.{$hidden->id},openChats.{$gone}");

        $this->assertSame('Of others', $response['props']['openChats'][$hidden->id]['label']);
        $this->assertNull($response['props']['openChats'][$gone]);
    }

    public function test_a_page_without_an_open_chat_reads_nothing_of_it(): void
    {
        $this->actor();

        $page = $this->get(route('settings'))->assertOk()->viewData('page');

        $this->assertArrayNotHasKey('openChats', $page['props']);
        $this->assertArrayNotHasKey('openConversations', $page['props']);
        $this->assertArrayNotHasKey('chatChoices', $page['props']);
    }
}
