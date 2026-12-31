<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Drivers\Claude\ClaudeAccountProvider;
use Domain\Chat\Jobs\EndChatNaming;
use Domain\Chat\Jobs\NameChat;
use Domain\Chat\Listeners\NameChatByFirstMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(NameChatByFirstMessage::class)]
final class NameChatByFirstMessageTest extends AgentContainerTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * The message the tests send first.
     */
    private const string MESSAGE = "The export of invoices crashes when a row of it is empty\nCan you look at it?";

    private string $chatId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->chatId = $this->chatNamed(__('chat.unnamed'));
    }

    public function test_the_first_message_gives_the_chat_the_name_of_the_agent(): void
    {
        $this->agentRepliesWithAName();

        $this->inboxes()->send($this->chatId, self::MESSAGE);

        $this->assertStringContainsString($this->nameOf($this->chatId), $this->docker->output);
    }

    public function test_without_a_reply_the_chat_takes_the_first_words_of_its_message(): void
    {
        $this->inboxes()->send($this->chatId, self::MESSAGE);

        $this->assertSame('The export of invoices crashes when a…', $this->nameOf($this->chatId));
    }

    public function test_a_chat_is_named_on_the_account_of_its_own_user(): void
    {
        $owner = $this->actor();
        $own = $this->ownAccount(new ClaudeAccountProvider(), 'Own');

        $this->actor();

        $this->ownAccount(new ClaudeAccountProvider(), 'Other');

        $this->docker->output = File::get(base_path('tests/Recordings/Drivers/claude-disposable.json'));

        $this->asActor($owner, function () use ($owner): void {
            $chat = $this->openInbox(__('chat.unnamed'), [$owner]);

            $this->inboxes()->send($chat->id, self::MESSAGE);
        });

        $this->assertCount(1, $this->docker->startedContainers);
        $this->assertStringContainsString($own, $this->docker->startedContainers[0]->mounts[2]->source->get());
    }

    public function test_a_chat_whose_user_has_no_account_keeps_its_name_and_that_is_logged_once(): void
    {
        $this->ownAccount(new ClaudeAccountProvider(), 'Other');

        $chatId = $this->chatNamed(__('chat.unnamed'));

        Log::spy();

        $this->inboxes()->send($chatId, self::MESSAGE);

        $this->assertSame('The export of invoices crashes when a…', $this->nameOf($chatId));
        $this->assertFalse($this->isNaming($chatId));
        $this->assertSame([], $this->docker->startedContainers);

        Log::shouldHaveReceived('warning')->once();
    }

    public function test_a_message_of_only_a_file_names_the_chat_after_the_file(): void
    {
        $file = UploadedFile::fake()->createWithContent('invoices.csv', 'number,total');

        $this->inboxes()->send($this->chatId, body: '', files: $file);

        $this->assertSame('invoices.csv', $this->nameOf($this->chatId));
    }

    public function test_a_name_the_chat_was_given_meanwhile_stays(): void
    {
        $this->agentRepliesWithAName();

        Queue::fake([NameChat::class]);

        $this->inboxes()->send($this->chatId, self::MESSAGE);

        $this->assertSame('The export of invoices crashes when a…', $this->nameOf($this->chatId));

        $this->inboxes()->rename($this->chatId, 'Mine');

        $this->app->call([Queue::pushed(NameChat::class)->sole(), 'handle']);

        $this->assertSame('Mine', $this->nameOf($this->chatId));
    }

    public function test_a_chat_with_a_name_is_left_alone(): void
    {
        $this->agentRepliesWithAName();

        $named = $this->chatNamed('Invoices');

        $this->inboxes()->send($named, self::MESSAGE);

        $this->assertSame('Invoices', $this->nameOf($named));
        $this->assertSame([], $this->docker->startedContainers);
    }

    public function test_a_chat_the_user_named_back_and_a_later_message_get_no_other_name(): void
    {
        $this->agentRepliesWithAName();

        Queue::fake([NameChat::class]);

        $this->inboxes()->send($this->chatId, self::MESSAGE);
        $this->inboxes()->send($this->chatId, 'And one more thing');

        $job = Queue::pushed(NameChat::class)->sole();

        $this->inboxes()->rename($this->chatId, 'Mine');
        $this->inboxes()->rename($this->chatId, __('chat.unnamed'));

        $this->app->call([$job, 'handle']);

        $this->assertSame(__('chat.unnamed'), $this->nameOf($this->chatId));
        $this->assertSame([], $this->docker->startedContainers);
    }

    public function test_a_chat_waits_under_its_own_name_until_the_name_is_there(): void
    {
        $this->agentRepliesWithAName();

        Queue::fake([NameChat::class, EndChatNaming::class]);

        $this->inboxes()->send($this->chatId, self::MESSAGE);

        $this->assertTrue($this->isNaming($this->chatId));
        $this->assertSame(__('chat.unnamed'), $this->nameOf($this->chatId));

        $this->app->call([Queue::pushed(NameChat::class)->sole(), 'handle']);

        $this->assertFalse($this->isNaming($this->chatId));
        $this->assertNotSame(__('chat.unnamed'), $this->nameOf($this->chatId));
    }

    public function test_a_name_that_never_comes_ends_with_the_first_words_and_a_late_one_is_left_out(): void
    {
        $this->agentRepliesWithAName();

        Queue::fake([NameChat::class, EndChatNaming::class]);

        $this->inboxes()->send($this->chatId, self::MESSAGE);
        $this->app->call([Queue::pushed(EndChatNaming::class)->sole(), 'handle']);
        $this->app->call([Queue::pushed(NameChat::class)->sole(), 'handle']);

        $this->assertFalse($this->isNaming($this->chatId));
        $this->assertSame('The export of invoices crashes when a…', $this->nameOf($this->chatId));
        $this->assertSame([], $this->docker->startedContainers);
    }

    public function test_a_chat_waits_no_longer_than_a_minute_even_when_no_job_ends_it(): void
    {
        Queue::fake([NameChat::class, EndChatNaming::class]);

        $this->inboxes()->send($this->chatId, self::MESSAGE);
        $this->travel(61)->seconds();

        $this->assertFalse($this->isNaming($this->chatId));
    }

    public function test_a_chat_its_user_names_waits_no_longer(): void
    {
        Queue::fake([NameChat::class, EndChatNaming::class]);

        $this->inboxes()->send($this->chatId, self::MESSAGE);
        $this->inboxes()->rename($this->chatId, 'Mine');

        $this->assertFalse($this->isNaming($this->chatId));
    }

    /**
     * Whether a name is being made for the chat.
     */
    private function isNaming(string $chatId): bool
    {
        return $this->inboxes()->findOrFailById($chatId)->isNaming();
    }

    /**
     * Connects an account whose driver replies with a name.
     */
    private function agentRepliesWithAName(): void
    {
        $this->codexAccount('Work');

        $this->docker->output = File::get(base_path('tests/Recordings/Drivers/codex-disposable.jsonl'));
    }

    /**
     * A chat of the signed-in user under the name, by its id.
     */
    private function chatNamed(string $name): string
    {
        return $this->openInbox($name, [$this->actor()])->id;
    }

    /**
     * The name the chat has now.
     */
    private function nameOf(string $chatId): string
    {
        return $this->inboxes()->findOrFailById($chatId)->label;
    }

    /**
     * The inboxes.
     */
    private function inboxes(): InboxesApi
    {
        return $this->domain(InboxesApi::class);
    }
}
