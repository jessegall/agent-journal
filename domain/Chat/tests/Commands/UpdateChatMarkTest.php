<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Processes\Enums\Tone;
use App\Deprecated\Skills\Models\SkillReadEntry;
use App\Deprecated\States\Data\ChangeOrigin;
use App\Deprecated\States\Data\FactAddress;
use App\Deprecated\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Commands\UpdateChatMark\UpdateChatMarkCommand;
use Domain\Chat\Data\MarkSnapshot;
use Domain\Chat\Dtos\MarkChange;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Models\ActivityMark;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Tests\TestCase;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A mark's change shown in the chat its fact named: a new mark is one event line, a replay of the same version changes
 * nothing, and a recipient no longer in the chat is shown nothing.
 */
#[TestsCommand(UpdateChatMarkCommand::class)]
final class UpdateChatMarkTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['chat_messages', 'chat_activity_marks', 'agent_stacks', 'shell_receipts'];

    public function test_a_new_mark_shows_once_as_an_event_line_and_a_replay_changes_nothing(): void
    {
        $this->journal->owner()->agent('Builder');
        $chat = $this->journal->run(new StartChatCommand([$this->journal->actorCalled('Owner'), $this->journal->actorCalled('Builder')]))->get()->id;
        $change = $this->skillChange($chat, 'Builder');

        $shown = $this->journal->run(new UpdateChatMarkCommand($change))->get();
        $replayed = $this->journal->run(new UpdateChatMarkCommand($change));

        $mark = ActivityMark::query()->sole();
        $line = ChatMessage::query()->where('inbox_id', $chat)->where('source_id', $mark->id)->sole();
        $this->assertEquals(RecordIdentity::of($mark), $shown);
        $this->assertTrue($replayed->isEmpty());
        $this->assertSame(ChatMessageType::Event, $line->type);
        $this->assertSame($change->snapshot->line, $mark->line);
        $this->assertSame(Icon::Skills, $mark->shown->icon);
    }

    public function test_a_recipient_no_longer_in_the_chat_is_shown_nothing(): void
    {
        $this->journal->owner()->agent('Builder')->agent('Outsider');
        $chat = $this->journal->run(new StartChatCommand([$this->journal->actorCalled('Owner'), $this->journal->actorCalled('Builder')]))->get()->id;

        $shown = $this->journal->run(new UpdateChatMarkCommand($this->skillChange($chat, 'Outsider')));

        $this->assertTrue($shown->isEmpty());
        $this->assertSame(0, ActivityMark::query()->count());
    }

    private function skillChange(string $chatId, string $agentName): MarkChange
    {
        $agent = $this->journal->actorCalled($agentName);
        $read = new RecordIdentity(SkillReadEntry::linkType(), (string) Str::ulid());
        $address = FactAddress::agentIn($agent->actorId(), $chatId);
        $origin = ChangeOrigin::of($read->id, $read, CarbonImmutable::now(), $agent, $address);
        $snapshot = MarkSnapshot::bounded('Skill journal loaded', Icon::Skills, Tone::Note, 'Loaded', null, 'journal', null);

        return MarkChange::occurrence($origin, $address, $snapshot);
    }
}
