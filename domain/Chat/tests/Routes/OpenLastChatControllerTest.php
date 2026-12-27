<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Http\Middleware\LoadChildPage;
use Domain\Chat\Http\Controllers\OpenLastChatController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OpenLastChatController::class)]
final class OpenLastChatControllerTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_it_goes_to_the_chat_opened_last_whose_tab_is_open_and_else_to_the_list(): void
    {
        $user = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $first = $this->openInbox('First', [$user])->id;
        $second = $this->openInbox('Second', [$user])->id;

        foreach ([$first, $second] as $chatId) {
            $this->travel(1)->minutes();
            $inboxes->open($chatId);
        }

        $this->get('/last-chat')->assertRedirect("/chats/{$second}");

        $inboxes->hide($second);

        $this->get('/last-chat')->assertRedirect("/chats/{$first}");

        $inboxes->hide($first);

        $this->get('/last-chat')->assertRedirect('/chats');
    }

    public function test_from_a_chat_it_goes_to_the_list(): void
    {
        $chatId = $this->openInbox('Talk', [$this->actor()])->id;
        $fromChat = [LoadChildPage::SHOWN_PAGE_HEADER => "/chats/{$chatId}/plans"];
        $fromTasks = [LoadChildPage::SHOWN_PAGE_HEADER => '/tasks'];

        $this->get('/last-chat', $fromChat)->assertRedirect('/chats');
        $this->get('/last-chat', $fromTasks)->assertRedirect("/chats/{$chatId}");
    }
}
