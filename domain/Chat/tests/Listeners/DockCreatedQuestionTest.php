<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Listeners\DockCreatedQuestion;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsChatQuestions;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;

#[Tests(DockCreatedQuestion::class)]
final class DockCreatedQuestionTest extends EngineTestCase
{
    use SeedsChatQuestions;

    public function test_a_question_waits_as_a_card_only_in_the_chat_of_its_mark(): void
    {
        $actor = $this->actor();
        $chat = $this->chatOf($actor);
        $secondChat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Second']), [$actor]);

        $this->question();

        $item = DockItem::query()->openIn($chat->id)->option()->get();

        $this->assertTrue($item->is_waiting);
        $this->assertSame(0, DockItem::query()->openIn($secondChat->id)->count());
    }

    public function test_a_question_of_no_chat_is_docked_nowhere(): void
    {
        $this->actor();

        $this->question();

        $this->assertDatabaseCount('chat_dock_items', 0);
    }
}
