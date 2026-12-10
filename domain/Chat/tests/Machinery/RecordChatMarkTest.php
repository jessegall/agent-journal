<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Deprecated\Records\Commands\DeliverDueFacts\DeliverDueFactsCommand;
use App\Deprecated\Records\Enums\FactDeliveryStatus;
use App\Deprecated\Records\Models\PendingFactDelivery;
use App\Deprecated\Skills\Enums\ReadEvidence;
use App\Deprecated\Skills\Events\SkillRead;
use App\Deprecated\Skills\Support\SkillReadCodec;
use App\Deprecated\States\Contracts\StateBuilder;
use App\Deprecated\States\Data\ChangeOrigin;
use App\Deprecated\States\Data\FactAddress;
use App\Deprecated\States\StartPayloads\InboxReading;
use App\Deprecated\States\StartPayloads\SessionStart;
use App\Deprecated\States\ToolWorkRootState;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Carbon\CarbonImmutable;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Listeners\RecordChatMark;
use Domain\Chat\Models\ActivityMark;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Tests\TestCase;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\Support\Seeding\SessionHook;
use Tests\Deprecated\Support\Seeding\StateHandle;

/**
 * A real skill read reaches Chat as a mark: read while the agent works in a chat, that chat shows it once and the
 * agent's other chats stay quiet; read with no conversation, no chat shows it.
 */
#[TestsMachinery(RecordChatMark::class)]
final class RecordChatMarkTest extends TestCase
{
    use CommitsHookRecords;
    use UsesTemporaryRootFolders;

    protected const array TABLES = [
        'agent_stacks',
        'chat_activity_marks',
        'chat_messages',
        'inbox_members',
        'message_handlings',
        'message_reads',
        'messages',
        'pending_fact_deliveries',
        'shell_receipts',
        'skill_generations',
        'skill_reads',
    ];

    public function test_a_skill_read_while_working_in_a_chat_shows_once_in_that_chat_only(): void
    {
        $this->readerWithSkills();
        $owner = $this->journal->actorCalled('Owner');
        $reader = $this->journal->actorCalled('Reader');
        $chat = $this->journal->actAs('Owner')->run(new StartChatCommand([$owner, $reader]))->get()->id;
        $other = $this->journal->actAs('Owner')->run(new StartChatCommand([$owner, $reader, $this->journal->actorCalled('Planner')]))->get()->id;
        $this->journal->actAs('Owner')->run(new SendMessageCommand($chat, 'Load the journal skill.'));
        $reading = $this->app->make(StateBuilder::class)->make(new InboxReading($chat, $reader->actorId()));

        $this->journal->stateOn('Reader', $reading, fn (StateHandle $state) => $state
            ->steps([SessionHook::skillLoaded('journal')], fn (StateAssert $stack) => $stack->isLive()));

        $mark = ActivityMark::query()->sole();
        $delivery = PendingFactDelivery::query()->sole();
        $this->assertSame($chat, $mark->chat_id);
        $this->assertSame(FactDeliveryStatus::Delivered, $delivery->status);
        $this->assertNull($delivery->fields);
        $this->assertSame(1, ChatMessage::query()->where('inbox_id', $chat)->where('source_id', $mark->id)->count());
        $this->assertSame(0, ChatMessage::query()->where('inbox_id', $other)->where('source_id', $mark->id)->count());
    }

    public function test_a_skill_read_with_no_conversation_shows_in_no_chat(): void
    {
        $this->readerWithSkills();
        $root = new ToolWorkRootState(new SessionStart($this->journal->sessionCalled('Reader')->target));

        $this->journal->stateOn('Reader', $root, fn (StateHandle $state) => $state
            ->steps([SessionHook::skillLoaded('journal')], fn (StateAssert $stack) => $stack->isLive()));

        $this->assertSame(0, ActivityMark::query()->count());
        $this->assertSame(0, PendingFactDelivery::query()->count());
    }

    public function test_a_delivery_that_fails_is_put_back_with_a_wait_and_taken_once_it_reads_again(): void
    {
        $this->readerWithSkills();
        $owner = $this->journal->actorCalled('Owner');
        $reader = $this->journal->actorCalled('Reader');
        $chat = $this->journal->actAs('Owner')->run(new StartChatCommand([$owner, $reader]))->get()->id;
        $this->journal->actAs('Owner')->run(new SendMessageCommand($chat, 'Load the journal skill.'));
        $reading = $this->app->make(StateBuilder::class)->make(new InboxReading($chat, $reader->actorId()));
        $this->journal->stateOn('Reader', $reading, fn (StateHandle $state) => $state
            ->steps([SessionHook::skillLoaded('journal')], fn (StateAssert $stack) => $stack->isLive()));
        $mark = ActivityMark::query()->sole();
        $fields = $this->deliveryFieldsOf($mark);
        $chatRecord = ChatResolver::one($chat)->resolve();
        $chatRecord->deleteActivityMark($mark->id);
        $eventIds = ChatMessage::query()->where('inbox_id', $chat)->where('type', ChatMessageType::Event)->pluck('id');

        foreach ($eventIds as $eventId) {
            $chatRecord->deleteChatMessage($eventId);
        }

        PendingFactDelivery::query()->update(['status' => FactDeliveryStatus::Pending, 'fields' => '{"values": {}}', 'due_at' => now()]);
        $this->journal->asSystem(new DeliverDueFactsCommand(10));

        $failed = PendingFactDelivery::query()->sole();
        $this->assertSame(FactDeliveryStatus::Pending, $failed->status);
        $this->assertSame(1, $failed->attempts);
        $this->assertSame(0, ActivityMark::query()->count());

        PendingFactDelivery::query()->update(['fields' => $fields]);
        $this->travel(5)->minutes();
        $this->journal->asSystem(new DeliverDueFactsCommand(10));

        $this->assertSame(FactDeliveryStatus::Delivered, PendingFactDelivery::query()->sole()->status);
        $this->assertSame(1, ActivityMark::query()->count());
    }

    private function readerWithSkills(): void
    {
        $this->useTemporaryFolderFor(RootFolder::SessionSkills);
        $this->journal->owner()->agent('Reader')->agent('Planner')->refreshSkills();
        $this->journal->handSkillsTo($this->journal->sessionCalled('Reader'));
    }

    /**
     * The fields a delivery of this skill mark's read held, written again the way its codec writes them.
     */
    private function deliveryFieldsOf(ActivityMark $mark): string
    {
        $session = $this->journal->sessionCalled('Reader');
        $entry = $session->skillReadEntries()->sole();
        $address = FactAddress::agentIn($session->agent_id, (string) $mark->chat_id);
        $origin = ChangeOrigin::of($entry->id, RecordIdentity::of($entry), CarbonImmutable::now(), $mark->author(), $address);
        $read = new SkillRead($session->id, 'journal', ReadEvidence::FullFileRead, 1, $origin);

        return json_encode(['values' => new SkillReadCodec()->encode($read)], JSON_THROW_ON_ERROR);
    }
}
