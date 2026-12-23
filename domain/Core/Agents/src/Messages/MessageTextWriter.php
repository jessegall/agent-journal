<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Dto\MessageBatch;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\OwnerInboxReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Writes a message as an agent reads it: its text, what it replies to and its files.
 */
final readonly class MessageTextWriter
{
    /**
     * How much of a message that is answered stands above the answer, enough to know which one it is.
     */
    private const int QUOTE_LENGTH = 100;

    /**
     * How the line above each message names its inbox and the message, read back from a prompt.
     */
    private const string ORIGIN_PATTERN = '/\[inbox=([0-9a-z]+), message=([0-9a-z]+)/';

    public function __construct(
        private LinkedRecordWriter $records,
        private InboxesApi $inboxes,
        private CurrentActor $current,
        private ActorNameReader $names,
        private OwnerInboxReader $ownerInboxes,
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
     * @return MessageBatch
     */
    public function textsOf(string $inboxId, array $messageIds, Actor $reader): MessageBatch
    {
        $filters = MessageFilters::inInbox($inboxId)->only($messageIds)->withQuoteAndFiles();
        $messages = $this->current->withoutActor(fn (): Collection => $this->inboxes->findMessages($filters));

        $subject = $this->records->referencesOf($inboxId);
        $files = $this->filesOf($messages, $reader);
        $writerIds = $messages->pluck('actorId')->unique()->values()->all();
        $names = $this->writerNamesOf($writerIds);

        $texts = $messages->map(static function (MessageContract $message) use ($names, $files, $subject): string {
            return self::textOf($message, $names[$message->actorId], $files, $subject);
        });

        $newest = Option::fromValue($messages->last());

        if ($newest->filter($this->ownerInboxes->isAnswerOfAgent(?, $reader))->isDefined()
            && $this->ownerInboxes->inboxOf($reader->actorId())->isDefined()) {
            $texts->push(__('agents.messages.text.for_your_user'));
        }

        return new MessageBatch($texts->implode("\n\n"), $messages->pluck('version', 'id')->all());
    }

    /**
     * The name each writer has above its messages: an agent its own, a user as the agent's user, the journal as itself.
     *
     * @param  list<string>  $writerIds
     * @return array<string, string>
     */
    private function writerNamesOf(array $writerIds): array
    {
        $names = $this->names->namesOf($writerIds);
        $agentIds = Agent::query()->forActorIds($writerIds)->pluck('actor_id')->all();

        foreach (array_diff($writerIds, $agentIds) as $writerId) {
            $names[$writerId] = self::labelOf($writerId, $names[$writerId]);
        }

        return $names;
    }

    /**
     * The name of a writer that is no agent, with what it is behind it.
     */
    private static function labelOf(string $writerId, string $name): string
    {
        if (JournalActor::hasId($writerId)) {
            return __('agents.messages.text.journal', ['name' => $name]);
        }

        return __('agents.messages.text.user', ['name' => $name]);
    }

    /**
     * A message as an agent reads it, under a line naming its inbox, its id and who wrote it, a user as the agent's own, with the message it answers as Markdown quote lines and its files.
     *
     * @param  MessageContract  $message
     * @param  string  $writerName
     * @param  array<string, string>  $files  each file as the agent reads it, by the upload's id
     * @param  Option<string>  $subject
     * @return string
     */
    private static function textOf(
        MessageContract $message,
        string $writerName,
        array $files,
        Option $subject = new None(),
    ): string {
        $origin = __('agents.messages.text.origin', [
            'inbox' => $message->inboxId,
            'message' => $message->id,
            'writer' => $writerName,
            'about' => $subject->map(static fn (string $records): string => ", about={$records}")->getOrElse('')
                .($message->version > 1 ? ', '.__('agents.messages.text.changed') : ''),
        ]);

        $uploadIds = $message->attachedUploads()->pluck('id')->flip()->all();

        $texts = array_filter([
            $origin,
            ...Option::when($message->requestsAnswer, static fn (): string => __('agents.messages.text.answer_requested')),
            ...$message->quotedMessage()->map(self::quoteOf(...)),
            $message->body,
            ...array_values(array_intersect_key($files, $uploadIds)),
        ], static fn (string $text): bool => Option::fromValue($text)->isDefined());

        return implode("\n\n", $texts);
    }

    /**
     * The files given with the messages as the reader reads them, by the file's id.
     *
     * @param  Collection<string, covariant MessageContract>  $messages
     * @param  Actor  $reader
     * @return array<string, string>
     */
    private function filesOf(Collection $messages, Actor $reader): array
    {
        $uploads = $messages->flatMap->attachedUploads();

        if ($uploads->isEmpty()) {
            return [];
        }

        $readsInContainer = self::readsUploadsInContainer($reader);
        $files = [];

        foreach ($uploads as $upload) {
            $files[$upload->id] = self::attachmentOf($upload, self::headingOf($upload, $readsInContainer));
        }

        return $files;
    }

    /**
     * A file as the agent reads it: a text file whole in a Markdown code block, any other by where the agent opens it.
     */
    private static function attachmentOf(UploadContract $upload, string $heading): string
    {
        $mark = '```';

        return $upload->readableText()
            ->map(static fn (string $whole): string => "{$heading}:\n{$mark}\n{$whole}\n{$mark}")
            ->getOrElse(__('agents.messages.text.attachment_of.get_or_else', [
                'heading' => $heading,
                'mime_type' => $upload->mimeType,
            ]));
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
        return __('agents.messages.text.attachment_of.heading', [
            'upload' => $upload->name,
            'path' => $upload->containerPath(),
        ]);
    }

    /**
     * The line naming a file by the tool that reads it, for an agent that works outside the journal's containers.
     */
    private static function toolHeadingOf(UploadContract $upload): string
    {
        return __('agents.messages.text.attachment_of.tool_heading', [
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
    private static function quoteOf(MessageContract $replied): string
    {
        return __('agents.messages.text.quote', [
            'message' => $replied->id,
            'start' => Str::limit(Str::squish($replied->body), self::QUOTE_LENGTH),
        ]);
    }
}
