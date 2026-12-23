<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Http\Middleware\LoadChildPage;
use Domain\Chat\Http\Controllers\OpenLastChatController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(OpenLastChatController::class)]
final class OpenLastChatControllerTest extends EngineTestCase
{
    public function test_it_goes_to_the_chat_opened_last_whose_tab_is_open_and_else_to_the_list(): void
    {
        $user = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $first = $inboxes->create(label: 'First', members: [$user])->id;
        $second = $inboxes->create(label: 'Second', members: [$user])->id;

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
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$this->actor()])->id;
        $fromChat = [LoadChildPage::SHOWN_PAGE_HEADER => "/chats/{$chatId}/plans"];
        $fromTasks = [LoadChildPage::SHOWN_PAGE_HEADER => '/tasks'];

        $this->get('/last-chat', $fromChat)->assertRedirect('/chats');
        $this->get('/last-chat', $fromTasks)->assertRedirect("/chats/{$chatId}");
    }
}
