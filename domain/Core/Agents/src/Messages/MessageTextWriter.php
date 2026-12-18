<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Uploads\UploadMountResolver;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Core\Inboxes\Resources\UploadResource;

/**
 * Writes a message as an agent reads it: its text, what it replies to and its files.
 */
final readonly class MessageTextWriter
{
    public function __construct(
        private UploadMountResolver $uploads,
        private LinkedRecordWriter $records,
        private InboxesApi $inboxes,
    ) {}

    /**
     * The messages as the reader reads them, one after another.
     *
     * @param  iterable<MessageResource>  $messages
     * @param  Actor  $reader
     * @return string
     */
    public function textsOf(iterable $messages, Actor $reader): string
    {
        $texts = [];

        foreach ($messages as $message) {
            $texts[] = $this->textOf($message, $reader);
        }

        return implode("\n\n", $texts);
    }

    /**
     * A message as the reader reads it, after the line naming the record its chat is about and the message it answers
     * as Markdown quote lines.
     */
    public function textOf(MessageResource $message, Actor $reader): string
    {
        $replied = $this->inboxes->repliedMessageOf($message->inboxId, $message->id);
        $quote = $replied->map(self::quoteOf(...));
        $uploads = $this->inboxes->uploadsOfMessage($message->inboxId, $message->id);
        $readsInContainer = self::readsUploadsInContainer($reader);
        $files = $uploads->map($this->attachmentOf(?, $readsInContainer))->all();
        $inbox = $this->inboxes->findOrFail($message->inboxId);
        $subject = $this->records->lineOf($inbox);

        $origin = __('agents.messages.text.origin', [
            'inbox' => strtoupper($message->inboxId),
            'number' => $message->number,
        ]);

        $texts = array_filter([
            $origin,
            ...$subject,
            ...$quote,
            $message->body,
            ...$files,
        ], static fn (string $text): bool => Option::fromText($text)->isDefined());

        return implode("\n\n", $texts);
    }

    /**
     * A file given with the message as the agent reads it: a text file whole in a Markdown code block, any other by
     * where the agent opens it.
     */
    private function attachmentOf(UploadResource $upload, bool $readsInContainer): string
    {
        $mark = '```';
        $heading = $this->headingOf($upload, $readsInContainer);

        return $this->inboxes->readableTextOf($upload->inboxId, $upload->id)
            ->map(static fn (string $text): string => "{$heading}:\n{$mark}\n{$text}\n{$mark}")
            ->getOrElse(__('agents.messages.text.attachment_of.get_or_else', [
                'heading' => $heading,
                'mime_type' => $upload->mimeType,
            ]));
    }

    /**
     * The line naming a file where the agent opens it: at its path in its container, or through the journal's tool.
     */
    private function headingOf(UploadResource $upload, bool $readsInContainer): string
    {
        if ($readsInContainer) {
            return $this->containerHeadingOf($upload);
        }

        return self::toolHeadingOf($upload);
    }

    /**
     * The line naming a file at its path in the agent's container.
     */
    private function containerHeadingOf(UploadResource $upload): string
    {
        $path = $this->uploads->containerPathOf($upload);

        return __('agents.messages.text.attachment_of.heading', ['upload' => $upload->name, 'path' => $path]);
    }

    /**
     * The line naming a file by the tool that reads it, for an agent that works outside the journal's containers.
     */
    private static function toolHeadingOf(UploadResource $upload): string
    {
        return __('agents.messages.text.attachment_of.tool_heading', [
            'upload' => $upload->name,
            'inbox' => strtoupper($upload->inboxId),
            'id' => strtoupper($upload->id),
        ]);
    }

    /**
     * Whether the reader opens files at their path in its container, as its driver says; a reader that is no agent does.
     */
    private static function readsUploadsInContainer(Actor $reader): bool
    {
        $agent = Agent::query()->forActor($reader)->option();

        return $agent->map(static fn (Agent $found): bool => $found->driver::worksInAgentContainer())->getOrElse(true);
    }

    /**
     * A message's text as Markdown quote lines.
     */
    private static function quoteOf(MessageResource $replied): string
    {
        $lines = explode("\n", $replied->body);
        $quotedLines = array_map(static fn (string $line): string => "> {$line}", $lines);

        return implode("\n", $quotedLines);
    }
}
