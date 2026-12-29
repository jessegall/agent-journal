<?php

declare(strict_types=1);

namespace Domain\Chat\Entries\Factories;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Data\TextBlockData;
use App\Http\Support\LineBreakStyle;
use App\Http\Support\SafeMarkdown;
use Domain\Chat\Data\ChatAuthorData;
use Domain\Chat\Data\TalkData;
use Domain\Chat\Data\TalkEntryData;
use Domain\Chat\Dto\StartedAgentTalk;
use Domain\Chat\Entries\Contracts\MarkEntryFactory;
use Domain\Chat\Entries\EntryAuthorList;
use Domain\Chat\Entries\EntryQuote;
use Domain\Chat\Entries\TalkAddress;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\Dto\WorkMessageContent;
use Domain\Core\Agents\Enums\AgentLocation;
use Domain\Core\Agents\Enums\WorkMessageType;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Support\Str;
use Override;

/**
 * Makes the entry of what the agent of a chat and its child agents wrote each other, which opens the child agent beside
 * the chat.
 */
final readonly class WorkMessageEntryFactory implements MarkEntryFactory
{
    /**
     * The most characters of the plain words, which a list shows in a line or two.
     */
    private const int TEXT_LIMIT = 300;

    /**
     * @param  EntryAuthorList  $authors
     * @param  array<string, StartedAgentTalk>  $talks  by the id of their mark
     * @param  array<string, string>  $shownTexts  the text each shows, by the id of its mark
     */
    public function __construct(private EntryAuthorList $authors, private array $talks, private array $shownTexts) {}

    /**
     * {@inheritDoc}
     *
     * @return Option<TalkEntryData>
     */
    #[Override]
    public function entryOf(ChatMark $mark): Option
    {
        return Option::fromArraysValue($this->talks, $mark->id)->map($this->entryWith($mark, ?));
    }

    /**
     * The entry of the mark with what was written, by whoever of the two wrote it.
     */
    private function entryWith(ChatMark $mark, StartedAgentTalk $talk): TalkEntryData
    {
        $content = $talk->content;
        $shownText = $this->shownTexts[$mark->id];
        $writerId = self::writerIdOf($mark, $talk);
        $writer = $this->authors->authorOf($writerId);
        $readerId = $content->isByAssignee ? $mark->actor_id : $talk->child->actorId;
        $reader = $this->authors->authorOf($readerId);
        $source = RecordReference::to(Agent::class, $content->agentId);

        return TalkEntryData::from([
            ...$this->authors->valuesOf($mark),
            'actorId' => $writerId,
            'author' => $writer,
            'text' => Str::limit(SafeMarkdown::plainTextOf($shownText), self::TEXT_LIMIT, '…'),
            'html' => SafeMarkdown::htmlOf($shownText, LineBreakStyle::Kept),
            'textBlocks' => TextBlockData::listOf($shownText, $mark->id, LineBreakStyle::Kept),
            'message' => $this->shownOf($mark, $talk, $reader),
            'requestsAnswer' => $content->requestsAnswer,
            'answered' => $content->answered->map($this->authors->replyOf(...)),
            'href' => self::addressOf($mark, $content),
            'quote' => EntryQuote::ofTalk($writer, [$reader], $source, $content->text),
        ]);
    }

    /**
     * Who of the two wrote it.
     */
    private static function writerIdOf(ChatMark $mark, StartedAgentTalk $talk): string
    {
        if ($talk->content->isByAssignee) {
            return $talk->child->actorId;
        }

        return $mark->actor_id;
    }

    /**
     * What the entry shows beside the words.
     */
    private function shownOf(ChatMark $mark, StartedAgentTalk $talk, ChatAuthorData $reader): TalkData
    {
        $child = $talk->child;
        $content = $talk->content;
        $changedFiles = $content->changedFiles;

        $changes = Option::when(
            $changedFiles > 0,
            static fn (): string => trans_choice('chat.work_message.files', $changedFiles),
        );

        return TalkData::from([
            'agentId' => $content->agentId,
            'name' => $child->name,
            'agent' => $this->authors->authorOf($mark->actor_id),
            'readers' => [$reader],
            'between' => TalkData::betweenOf([$mark->actor_id, $child->actorId]),
            'badge' => AgentLocation::of($child)->badge(),
            'type' => $content->type,
            'isByAssignee' => $content->isByAssignee,
            'title' => $content->title->orElse($child->role),
            'mark' => $this->authors->authorOf($child->actorId)->mark,
            'changes' => $changes,
            'state' => $talk->state,
        ]);
    }

    /**
     * Where the card of what was written leads: the job to the child agent, everything after it to that message in its
     * chat. It names no host, so a page finds it in its own address.
     */
    private static function addressOf(ChatMark $mark, WorkMessageContent $content): string
    {
        if ($content->type->isNot(WorkMessageType::Job)) {
            return TalkAddress::ofChild($mark->inbox_id, $content->agentId, $mark->id);
        }

        return route('chats.subagents.show', [
            'inbox' => $mark->inbox_id,
            'record' => $content->agentId,
        ], absolute: false);
    }
}
