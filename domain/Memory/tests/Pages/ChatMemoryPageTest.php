<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Pages;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Http\Pages\ChatMemoryPage;
use Domain\Memory\Models\Memory;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatMemoryPage::class)]
final class ChatMemoryPageTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_a_memory_opens_beside_its_chat_and_not_for_a_second_user_of_that_chat(): void
    {
        $first = $this->actor();
        $agent = $this->agentActor();
        $second = $this->newActor();
        $chatId = $this->openInbox('Talk', [$first, $agent, $second])->id;

        $this->asActor(
            $agent,
            fn () => $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new('Heavy', 8))),
        );

        $address = route('chats.memories.show', [
            'inbox' => $chatId,
            'record' => Memory::query()->sole()->id,
        ]);

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.backHref', route('chats.memories', ['inbox' => $chatId]))
            ->where('record.title', 'Heavy'));

        $this->withExceptionHandling()->actingAs($second);
        $this->current()->actAs($second);

        $this->assertNotSame(200, $this->get($address)->getStatusCode());
    }
}
