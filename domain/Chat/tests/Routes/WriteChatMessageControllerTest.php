<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Files\FileSizeLimit;
use App\Http\Controllers\OpenChildCardController;
use App\Http\Enums\CardPlace;
use Domain\Chat\Commands\PlaceChatCard\PlaceChatCardCommand;
use Domain\Chat\Http\Controllers\WriteChatMessageController;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SwitchesPages;

#[TestSubject(WriteChatMessageController::class)]
final class WriteChatMessageControllerTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use ResolvesMessages;
    use SeedsAccounts;
    use SeedsInbox;
    use SwitchesPages;

    public function test_the_message_lands_in_the_chat_as_the_actor(): void
    {
        $chat = $this->chat();
        $actor = $this->app->make(CurrentActor::class)->actor();

        $this->from("/chats/{$chat->id}")
            ->post("/chats/{$chat->id}/messages", ['body' => 'Hello'])
            ->assertRedirect("/chats/{$chat->id}");

        $this->assertSame(['Hello'], $this->bodiesWrittenBy($chat->id, $actor->actorId()));
    }

    public function test_files_sent_with_a_message_show_on_it_and_download(): void
    {
        Storage::fake('uploads');

        $chat = $this->chat();
        $file = UploadedFile::fake()->createWithContent('notes.txt', 'Keep it short');

        $this->from("/chats/{$chat->id}")->post("/chats/{$chat->id}/messages", [
            'body' => 'See the file',
            'files' => [$file],
        ]);

        $page = $this->get("/chats/{$chat->id}");

        $page->assertInertia(
            fn (AssertableInertia $show) => $show->where('entries.items.0.attachments.0.name', 'notes.txt'),
        );

        $href = $page->inertiaProps('entries.items.0.attachments.0.href');

        $this->get($href)->assertDownload('notes.txt');
    }

    public function test_an_image_sent_alone_is_a_message_whose_attachment_shows_as_an_image(): void
    {
        Storage::fake('uploads');

        $chat = $this->chat();
        $image = UploadedFile::fake()->create('screen.png', 4, 'image/png');

        $this->from("/chats/{$chat->id}")->post("/chats/{$chat->id}/messages", [
            'body' => '',
            'files' => [$image],
        ])->assertSessionHasNoErrors();

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $show) => $show
            ->where('entries.items.0.attachments.0.name', 'screen.png')
            ->where('entries.items.0.attachments.0.isImage', true));
    }

    public function test_a_message_the_browser_sends_again_is_taken_once(): void
    {
        $chat = $this->chat();
        $message = ['body' => 'Hello', 'key' => 'one'];

        $this->post("/chats/{$chat->id}/messages", $message)->assertRedirect();
        $this->post("/chats/{$chat->id}/messages", $message)->assertRedirect();
        $this->post("/chats/{$chat->id}/messages", ['body' => 'Hello', 'key' => 'two'])->assertRedirect();

        $filters = MessageFilters::inInbox($chat->id)->first(5);
        $sent = $this->domain(InboxesApi::class)->findMessages($filters, new MessageHeaders());

        $this->assertCount(2, $sent);
    }

    public function test_a_message_with_a_file_sent_again_is_taken_once_with_one_file(): void
    {
        Storage::fake('uploads');

        $chat = $this->chat();

        foreach (['first', 'again'] as $attempt) {
            $file = UploadedFile::fake()->createWithContent('notes.txt', 'Keep it short');
            $message = ['body' => 'See the file', 'key' => 'one', 'files' => [$file]];

            $this->post("/chats/{$chat->id}/messages", $message)->assertRedirect();
        }

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $show) => $show
            ->has('entries.items', 1)
            ->has('entries.items.0.attachments', 1));
    }

    public function test_a_message_sent_again_with_other_words_gets_those_and_keeps_them_over_a_late_copy(): void
    {
        $chat = $this->chat();
        $actorId = $this->app->make(CurrentActor::class)->actor()->actorId();

        foreach (['Helo' => 0, 'Hello' => 1] as $body => $revision) {
            $this->post(
                "/chats/{$chat->id}/messages",
                ['body' => $body, 'key' => 'one', 'revision' => $revision],
            )->assertRedirect();
            $this->post(
                "/chats/{$chat->id}/messages",
                ['body' => $body, 'key' => 'one', 'revision' => $revision],
            )->assertRedirect();
        }

        $this->assertSame(['Hello'], $this->bodiesWrittenBy($chat->id, $actorId));

        $message = $this->messagesWrittenBy($chat->id, $actorId)[0];

        $changed = UpdateMessageData::new('Hello there');

        $this->dispatch(new UpdateMessageCommand($chat->id, $message->id, $changed));

        $this->post(
            "/chats/{$chat->id}/messages",
            ['body' => 'Hello', 'key' => 'one', 'revision' => 1],
        )->assertRedirect();

        $this->assertSame(['Hello there'], $this->bodiesWrittenBy($chat->id, $actorId));
    }

    public function test_an_older_version_that_arrives_after_a_newer_one_changes_nothing(): void
    {
        $chat = $this->chat();
        $actorId = $this->app->make(CurrentActor::class)->actor()->actorId();

        foreach (['First' => 0, 'Third' => 2, 'Second' => 1] as $body => $revision) {
            $this->post(
                "/chats/{$chat->id}/messages",
                ['body' => $body, 'key' => 'one', 'revision' => $revision],
            )->assertRedirect();
        }

        $this->assertSame(['Third'], $this->bodiesWrittenBy($chat->id, $actorId));
    }

    public function test_a_file_that_is_too_large_is_refused_with_the_limit(): void
    {
        $chat = $this->chat();

        $this->withExceptionHandling();

        $refusal = __('chat.message_request.file_too_large', ['megabytes' => FileSizeLimit::MEGABYTES]);

        $this->post("/chats/{$chat->id}/messages", ['files' => [UploadedFile::fake()->create('film.mp4', 21000)]])
            ->assertSessionHasErrors(['files.0' => $refusal]);
    }

    public function test_a_message_without_text_or_files_is_refused(): void
    {
        $chat = $this->chat();

        $this->withExceptionHandling();

        $this->from("/chats/{$chat->id}")
            ->post("/chats/{$chat->id}/messages", ['body' => ''])
            ->assertSessionHasErrors('body');
    }

    public function test_a_reply_replies_the_message_it_names(): void
    {
        $chat = $this->chat();

        $this->from("/chats/{$chat->id}")->post(
            "/chats/{$chat->id}/messages",
            ['body' => "**First**, with `code`:\n\n- one\n- two"],
        );

        $actorId = $this->app->make(CurrentActor::class)->actor()->actorId();

        $firstId = $this->messagesWrittenBy(
            $chat->id,
            $actorId,
        )[0]->id;

        $this->from("/chats/{$chat->id}")->post("/chats/{$chat->id}/messages", [
            'body' => 'Second',
            'repliesToMessageId' => $firstId,
        ]);

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.1.replyTo.id', $firstId)
            ->where('entries.items.1.replyTo.text', 'First, with code: one two')
            ->where('entries.items.1.replyTo.isByViewer', true));
    }

    public function test_a_26_character_reply_id_that_is_not_a_ulid_is_refused(): void
    {
        $chat = $this->chat();
        $messageId = str_repeat('x', 26);

        $this->withExceptionHandling()
            ->postJson("/chats/{$chat->id}/messages", [
                'body' => 'Hello',
                'repliesToMessageId' => $messageId,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('repliesToMessageId');
    }

    public function test_a_message_sent_beside_a_panel_leaves_the_panel_as_it_is(): void
    {
        [$chatId, $childId] = $this->chatWithAgentAndCardTab();
        $card = [OpenChildCardController::CARD_HEADER => 'subagents'];

        $panels = [
            [route('chats.subagents.chat', [$chatId, $childId], false), []],
            [route('chats.processes', $chatId, false), []],
            [route('chats.show', $chatId, false), $card],
        ];

        foreach ($panels as [$address, $headers]) {
            $shown = $this->withHeaders($headers)->openWhole($address);
            $this->flushHeaders();

            $message = ['body' => 'Hello'];
            $sent = $this->press($shown, 'post', "/chats/{$chatId}/messages", $message, $headers)->assertOk()->json();

            $this->assertSame($shown['url'], $sent['url'], $address);
            $this->assertArrayNotHasKey('panel', $sent['props'], $address);
        }
    }

    public function test_a_request_that_names_a_card_gets_the_card_in_the_panel(): void
    {
        [$chatId, $childId] = $this->chatWithAgentAndCardTab();
        $address = route('chats.subagents.chat', [$chatId, $childId], false);
        $shown = $this->openWhole($address);
        $card = [OpenChildCardController::CARD_HEADER => 'subagents'];

        $sent = $this->press($shown, 'post', "/chats/{$chatId}/messages", ['body' => 'Hello'], $card)->assertOk();

        $this->assertNotSame($shown['props']['panel']['component'], $sent->json('props.panel.component'));
    }

    /**
     * A chat of an agent with a child agent, whose viewer keeps the card of child agents as a tab of the panel.
     *
     * @return array{string, string}
     */
    private function chatWithAgentAndCardTab(): array
    {
        $user = $this->actor();
        $accountId = $this->codexAccount('Agents');
        $parent = $this->agentOn($accountId);
        $child = $this->agentOn($accountId);
        $chatId = $this->inboxWith($user, $parent)->id;
        $inboxId = $this->inboxWith($parent, $child)->id;
        $receipt = AssignmentReceiptData::new(InboxSubject::of($chatId), hash('sha256', 'a'), hash('sha256', 'b'));
        $assign = new AssignAgentCommand($parent->id, $child->id, $inboxId, 'Read the routes.', $receipt);

        Queue::fake();

        $this->asActor($parent, fn () => $this->dispatch($assign));
        $this->dispatch(new PlaceChatCardCommand('subagents', CardPlace::Tabs));

        return [$chatId, $child->id];
    }

    private function chat(): InboxContract
    {
        $actor = $this->actor();

        return $this->openInbox('Talk', [$actor]);
    }
}
