<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Records\RecordReference;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Commands\CreateChatPin\CreateChatPinCommand;
use Domain\Chat\Events\ChatPinCreated;
use Domain\Chat\Events\ChatPinUpdated;
use Domain\Chat\Exceptions\ChatPinRefused;
use Domain\Chat\Models\ChatPin;
use Domain\Chat\Tests\Support\SeedsChatPins;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateChatPinCommand::class)]
final class CreateChatPinTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsChatPins;
    use SeedsDockItems;
    use SeedsInbox;

    public function test_the_same_pinned_again_gets_the_new_words_and_goes_first(): void
    {
        $chatId = $this->dockChat();

        $first = $this->pin($chatId, 'https://example.com/booking', 'The page is nearly ready');

        $this->travel(1)->seconds();
        $this->pin($chatId, $this->bookmarkRecord(), 'Try it');

        $this->travel(1)->seconds();
        $this->recordEvents();

        $again = $this->pin($chatId, 'https://example.com/booking', 'The page is ready');

        $this->assertSame($first->id, $again->id);
        $this->assertSame(['The page is ready', 'Try it'], $this->pinnedTextsIn($chatId));
        $this->assertRaised(ChatPinUpdated::class);
        $this->assertNotRaised(ChatPinCreated::class);
    }

    #[TestWith(['example'])]
    #[TestWith(['javascript:alert(1)'])]
    #[TestWith(['ftp://example.com/file'])]
    #[TestWith(['task:01jzzzzzzzzzzzzzzzzzzzzzzz'])]
    public function test_only_a_web_address_a_record_or_a_message_that_is_there_can_be_pinned(string $destination): void
    {
        $chatId = $this->dockChat();

        try {
            $this->pin($chatId, $destination);
        } catch (ValidationException|ChatPinRefused) {
            $this->assertDatabaseCount('chat_pins', 0);

            return;
        }

        $this->fail('The pin was taken.');
    }

    public function test_a_message_is_pinned_in_its_own_chat_only(): void
    {
        $chatId = $this->dockChat();
        $otherChatId = $this->dockChat();
        $message = $this->domain(InboxesApi::class)->send($chatId, 'Start with two languages.');

        $this->pin($chatId, "message:{$message->id}");

        $this->assertThrows(
            fn () => $this->pin($otherChatId, "message:{$message->id}"),
            ChatPinRefused::class,
        );
        $this->assertDatabaseCount('chat_pins', 1);
    }

    public function test_a_command_cannot_be_pinned_as_it_is_something_to_follow(): void
    {
        $chatId = $this->workingChat();
        $record = RecordReference::to(Process::class, $this->commandIn($chatId, 'toolu_1'))->toText();

        $this->assertThrows(fn () => $this->pin($chatId, $record), ChatPinRefused::class);
    }

    public function test_agents_have_six_pins_together_and_a_user_pins_beside_them(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $chatId = $this->openInbox('Talk', [$user, $agent])->id;

        $this->pin($chatId, 'https://example.com/mine');

        $this->asActor($agent, function () use ($chatId): void {
            foreach (range(1, ChatPin::AGENT_PIN_LIMIT) as $number) {
                $this->pin($chatId, "https://example.com/{$number}");
            }

            $this->pin($chatId, 'https://example.com/1', 'New words');

            $this->assertThrows(fn () => $this->pin($chatId, 'https://example.com/7'), ChatPinRefused::class);
        });

        $this->pin($chatId, 'https://example.com/also-mine');

        $this->assertDatabaseCount('chat_pins', ChatPin::AGENT_PIN_LIMIT + 2);
    }
}
