<?php

declare(strict_types=1);

namespace Domain\Chat\Entries\Factories;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\TextBlockData;
use App\Http\Support\LineBreakStyle;
use App\Http\Support\SafeMarkdown;
use Domain\Chat\Data\SubagentMessageData;
use Domain\Chat\Data\SubagentMessageEntryData;
use Domain\Chat\Dto\SubagentTalk;
use Domain\Chat\Entries\Contracts\MarkEntryFactory;
use Domain\Chat\Entries\EntryAuthorList;
use Domain\Chat\Http\Requests\AgentMessagesRequest;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\AgentPlaceBadge;
use Domain\Core\Agents\Dto\SubagentMessageContent;
use Domain\Core\Agents\Enums\SubagentMessageType;
use Override;

/**
 * Makes the entry of what the agent of a chat and its subagents wrote each other, which opens the subagent beside the chat.
 */
final readonly class SubagentMessageEntryFactory implements MarkEntryFactory
{
    /**
     * @param  EntryAuthorList  $authors
     * @param  array<string, SubagentTalk>  $talks  by the id of their mark
     * @param  array<string, string>  $shownTexts  the text each shows, by the id of its mark
     */
    public function __construct(private EntryAuthorList $authors, private array $talks, private array $shownTexts) {}

    /**
     * {@inheritDoc}
     *
     * @return Option<SubagentMessageEntryData>
     */
    #[Override]
    public function entryOf(ChatMark $mark): Option
    {
        return Option::fromArraysValue($this->talks, $mark->id)->map($this->entryWith($mark, ?));
    }

    /**
     * The entry of the mark with what was written, by whoever of the two wrote it.
     */
    private function entryWith(ChatMark $mark, SubagentTalk $talk): SubagentMessageEntryData
    {
        $content = $talk->content;
        $shownText = $this->shownTexts[$mark->id];
        $writerId = self::writerIdOf($mark, $talk);

        return SubagentMessageEntryData::from([
            ...$this->authors->valuesOf($mark),
            'actorId' => $writerId,
            'author' => $this->authors->authorOf($writerId),
            'text' => $content->text->getOrElse(''),
            'html' => SafeMarkdown::htmlOf($shownText, LineBreakStyle::Kept),
            'textBlocks' => TextBlockData::listOf($shownText, $mark->id, LineBreakStyle::Kept),
            'message' => $this->shownOf($mark, $talk),
            'requestsAnswer' => $content->requestsAnswer,
            'href' => self::addressOf($mark, $content),
        ]);
    }

    /**
     * Who of the two wrote it.
     */
    private static function writerIdOf(ChatMark $mark, SubagentTalk $talk): string
    {
        if ($talk->content->isBySubagent) {
            return $talk->subagent->actorId;
        }

        return $mark->actor_id;
    }

    /**
     * What the entry shows beside the words.
     */
    private function shownOf(ChatMark $mark, SubagentTalk $talk): SubagentMessageData
    {
        $subagent = $talk->subagent;
        $content = $talk->content;
        $changedFiles = $content->changedFiles;

        $changes = Option::when(
            $changedFiles > 0,
            static fn (): string => trans_choice('chat.subagent_message.files', $changedFiles),
        );

        return SubagentMessageData::from([
            'agentId' => $content->agentId,
            'name' => $subagent->name,
            'parent' => $this->authors->authorOf($mark->actor_id),
            'badge' => new Some(AgentPlaceBadge::of($subagent)),
            'type' => $content->type,
            'isBySubagent' => $content->isBySubagent,
            'title' => $content->title->orElse($subagent->role),
            'mark' => $this->authors->authorOf($subagent->actorId)->mark,
            'changes' => $changes,
            'state' => $talk->state,
        ]);
    }

    /**
     * Where the card of what was written leads: the job to the subagent, everything after it to that message in its chat.
     */
    private static function addressOf(ChatMark $mark, SubagentMessageContent $content): string
    {
        $parameters = [
            'inbox' => $mark->inbox_id,
            'record' => $content->agentId,
        ];

        if ($content->type->is(SubagentMessageType::Job)) {
            return route('chats.subagents.show', $parameters);
        }

        return route('chats.subagents.chat', [
            ...$parameters,
            AgentMessagesRequest::OPENED_MESSAGE => $mark->id,
        ]);
    }
}
