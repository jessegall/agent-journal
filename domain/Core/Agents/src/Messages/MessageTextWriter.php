<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Dto\FileText;
use Domain\Core\Agents\Dto\MessageBatch;
use Domain\Core\Agents\Dto\MessageWriter;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\OwnerInboxReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Container\Attributes\Scoped;

/**
 * Writes a message as an agent reads it: its text, what it replies to and its files.
 */
#[Scoped]
final readonly class MessageTextWriter
{
    /**
     * How much of a message that is answered stands above the answer, enough to know which one it is.
     */
    private const int QUOTE_LENGTH = 60;

    /**
     * How the line above each message names its inbox and the message, read back from a prompt: only at the start of a line,
     * where words from outside never stand.
     */
    private const string ORIGIN_PATTERN = '/^(?:\[journal\] )?\[inbox=([0-9a-z]+), message=([0-9a-z]+)/m';

    public function __construct(
        private LinkedRecordWriter $records,
        private InboxesApi $inboxes,
        private MessageWriterReader $writers,
        private OwnerInboxReader $ownerInboxes,
        private ShownWordsReader $shownWords,
    ) {}

    /**
     * The ids of the messages a prompt was given, in their order, read from the line above each of them.
     *
     * @param  string  $prompt
     * @return list<string>
     */
    public static function messageIdsIn(string $prompt): array
    {
        preg_match_all(self::ORIGIN_PATTERN, $prompt, $matches);

        return array_values(array_unique($matches[2]));
    }

    /**
     * The messages of the inbox as the reader reads them, one after another, each naming the record the inbox is about, and that its user waits when another agent answers it. Writing them opens nothing: the reader has read them once it was given the text.
     *
     * @param  string  $inboxId
     * @param  list<string>  $messageIds
     * @param  Actor  $reader
     * @param  Option<MessageRoom>  $room  for the answer of a hook, which holds the first that fit; none for all of them, whole
     * @return MessageBatch
     */
    public function textsOf(
        string $inboxId,
        array $messageIds,
        Actor $reader,
        Option $room = new None(),
    ): MessageBatch {
        $filters = MessageFilters::inInbox($inboxId)->only($messageIds)->withQuoteAndFiles();
        $messages = $this->inboxes->findMessages($filters);

        $subject = $this->records->referencesOf($inboxId);
        $writers = $this->writersOf($messages);
        $files = $this->filesOf($messages, $writers, $reader);

        $texts = $messages->map(self::textOf(?, $writers, $files, $subject, $room));

        foreach ($room as $limits) {
            $texts = new Collection($limits->fitting($texts->all()));
            $messages = $messages->intersectByKeys($texts);
        }

        $texts->push(...$this->shownWords->cuesFor($reader->actorId(), $messages, $writers, $room));

        $newest = Option::fromValue($messages->last());

        if ($newest->filter($this->ownerInboxes->isAnswerOfAgent(?, $reader))->isDefined()
            && $this->ownerInboxes->inboxOf($reader->actorId())->isDefined()) {
            $texts->push(__('agents.messages.text.for_your_user'));
        }

        $versions = $messages->pluck('version', 'id')->all();
        $writerIds = $messages->pluck('actorId', 'id')->all();

        return new MessageBatch($texts->implode("\n\n"), $versions, $writerIds);
    }

    /**
     * Who wrote the messages and those they answer, by the id of the writer.
     *
     * @param  Collection<string, covariant MessageContract>  $messages
     * @return array<string, MessageWriter>
     */
    private function writersOf(Collection $messages): array
    {
        $quotedIds = $messages
            ->flatMap(static fn (MessageContract $message): array => [...$message->quotedMessage()])
            ->map(static fn (MessageContract $quoted): string => $quoted->actorId);

        $writerIds = $messages->pluck('actorId')->concat($quotedIds)->unique()->values()->all();

        return $this->writers->writersOf($writerIds);
    }

    /**
     * A message as an agent reads it, under a line naming its inbox, its id and who wrote it, a user as the agent's own, with the message it answers as Markdown quote lines and its files.
     *
     * @param  MessageContract  $message
     * @param  array<string, MessageWriter>  $writers
     * @param  array<string, FileText>  $files  each file as the agent reads it, by the upload's id
     * @param  Option<string>  $subject
     * @param  Option<MessageRoom>  $room
     * @return string
     */
    private static function textOf(
        MessageContract $message,
        array $writers,
        array $files,
        Option $subject = new None(),
        Option $room = new None(),
    ): string {
        $writer = $writers[$message->actorId];

        $details = [...$subject->map(
            static fn (string $records): string => __('agents.messages.text.about', ['records' => $records]),
        )];

        if ($message->version > 1) {
            $details[] = __('agents.messages.text.changed');
        }

        $origin = __('agents.messages.text.origin', [
            'inbox' => $message->inboxId,
            'message' => $message->id,
            'writer' => $writer->label,
            'about' => implode($details),
        ]);

        $uploadIds = $message->attachedUploads()->pluck('id')->flip()->all();
        $attached = array_values(array_intersect_key($files, $uploadIds));

        $words = $room->map(static fn (MessageRoom $limits): string => $limits->wordsOf($message))
            ->getOrElse($message->body);

        $fileTexts = $room->map(static fn (MessageRoom $limits): array => $limits->filesOf($attached))
            ->getOrElse(array_column($attached, 'whole'));

        $texts = array_filter([
            $origin,
            ...Option::when(
                $message->requestsAnswer,
                static fn (): string => __('agents.messages.text.answer_requested'),
            ),
            ...$message->quotedMessage()->map(
                static fn (MessageContract $quoted): string => self::quoteOf($quoted, $writers[$quoted->actorId]),
            ),
            ...$writer->warnings,
            $writer->wordsOf($words),
            ...$fileTexts,
        ], static fn (string $text): bool => Option::fromValue($text)->isDefined());

        return implode("\n\n", $texts);
    }

    /**
     * The files given with the messages as the reader reads them, by the file's id; one from outside is only named.
     *
     * @param  Collection<string, covariant MessageContract>  $messages
     * @param  array<string, MessageWriter>  $writers
     * @param  Actor  $reader
     * @return array<string, FileText>
     */
    private function filesOf(Collection $messages, array $writers, Actor $reader): array
    {
        if ($messages->flatMap->attachedUploads()->isEmpty()) {
            return [];
        }

        $readsInContainer = self::readsUploadsInContainer($reader);
        $files = [];

        foreach ($messages as $message) {
            $isOutside = $writers[$message->actorId]->isOutside();

            foreach ($message->attachedUploads() as $upload) {
                if ($isOutside) {
                    $files[$upload->id] = self::unopenedFileOf($upload);
                } else {
                    $files[$upload->id] = self::attachmentOf($upload, $readsInContainer);
                }
            }
        }

        return $files;
    }

    /**
     * A file from outside: its name and the tool that reads it, never what it holds.
     */
    private static function unopenedFileOf(UploadContract $upload): FileText
    {
        $named = __('agents.messages.attachment.outside', [
            'upload' => OutsideText::nameOf($upload->name),
            'inbox' => $upload->inboxId,
            'id' => $upload->id,
        ]);

        return new FileText($named, $named);
    }

    /**
     * A file as the agent reads it: a text file whole in a Markdown code block, any other by where the agent opens it.
     */
    private static function attachmentOf(UploadContract $upload, bool $readsInContainer): FileText
    {
        $mark = '```';
        $heading = self::headingOf($upload, $readsInContainer);
        $line = $readsInContainer ? 'agents.messages.attachment.mounted' : 'agents.messages.attachment.typed';

        $named = __($line, [
            'heading' => $heading,
            'mime_type' => $upload->mimeType,
            'inbox' => $upload->inboxId,
            'id' => $upload->id,
        ]);

        $whole = $upload->readableText()
            ->map(static fn (string $text): string => "{$heading}:\n{$mark}\n{$text}\n{$mark}")
            ->getOrElse($named);

        return new FileText($named, $whole);
    }

    /**
     * The line naming a file where the agent opens it: at its path in its container, or through the journal's tool.
     */
    private static function headingOf(UploadContract $upload, bool $readsInContainer): string
    {
        if ($readsInContainer) {
            return self::containerHeadingOf($upload);
        }

        return self::toolHeadingOf($upload);
    }

    /**
     * The line naming a file at its path in the agent's container.
     */
    private static function containerHeadingOf(UploadContract $upload): string
    {
        return __('agents.messages.attachment.heading', [
            'upload' => $upload->name,
            'path' => $upload->containerPath(),
        ]);
    }

    /**
     * The line naming a file by the tool that reads it, for an agent that works outside the journal's containers.
     */
    private static function toolHeadingOf(UploadContract $upload): string
    {
        return __('agents.messages.attachment.tool_heading', [
            'upload' => $upload->name,
            'inbox' => $upload->inboxId,
            'id' => $upload->id,
        ]);
    }

    /**
     * Whether the reader opens files at their path in its container; a reader that is no agent does.
     */
    private static function readsUploadsInContainer(Actor $reader): bool
    {
        $agent = Agent::query()->forActor($reader)->option();

        return $agent->map(static fn (Agent $found): bool => $found->worksInAgentContainer())->getOrElse(true);
    }

    /**
     * A message's text as Markdown quote lines.
     */
    private static function quoteOf(MessageContract $replied, MessageWriter $writer): string
    {
        $key = $writer->isOutside() ? 'agents.messages.text.quote_outside' : 'agents.messages.text.quote';

        return __($key, [
            'message' => $replied->id,
            'start' => Str::limit(Str::squish($replied->body), self::QUOTE_LENGTH),
        ]);
    }
}
