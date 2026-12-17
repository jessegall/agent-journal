<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use Domain\Core\Agents\Uploads\UploadMountResolver;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Models\Upload;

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
     * @param  iterable<Message>  $messages
     * @return string
     */
    public function textsOf(iterable $messages): string
    {
        $texts = [];

        foreach ($messages as $message) {
            $texts[] = $this->textOf($message);
        }

        return implode("\n\n", $texts);
    }

    /**
     * A message as the reader reads it, after the line naming the record its chat is about and the message it answers
     * as Markdown quote lines.
     */
    public function textOf(Message $message): string
    {
        $replied = $this->inboxes->repliedMessageOf($message->inbox_id, $message->id);
        $quote = $replied->map(self::quoteOf(...))->getOrElse('');
        $uploads = $this->inboxes->uploadsOfMessage($message->inbox_id, $message->id);
        $files = $uploads->map($this->attachmentOf(...))->all();
        $inbox = $this->inboxes->findOrFail($message->inbox_id);
        $subject = $this->records->lineOf($inbox);

        $origin = __('agents.messages.text.origin', [
            'inbox' => strtoupper($message->inbox_id),
            'number' => $message->number,
        ]);

        $texts = array_filter([
            $origin,
            $subject,
            $quote,
            $message->body,
            ...$files,
        ], static fn (string $text): bool => $text !== '');

        return implode("\n\n", $texts);
    }

    /**
     * A file given with the message as the agent reads it: a text file whole in a Markdown code block, any other by
     * its name.
     */
    private function attachmentOf(Upload $upload): string
    {
        $mark = '```';
        $path = $this->uploads->containerPathOf($upload);
        $heading = __('agents.messages.text.attachment_of.heading', ['upload' => $upload->name, 'path' => $path]);

        return $upload->readableText()
            ->map(static fn (string $text): string => "{$heading}:\n{$mark}\n{$text}\n{$mark}")
            ->getOrElse(__('agents.messages.text.attachment_of.get_or_else', [
                'heading' => $heading,
                'mime_type' => $upload->mime_type,
            ]));
    }

    /**
     * A message's text as Markdown quote lines.
     */
    private static function quoteOf(Message $replied): string
    {
        $lines = explode("\n", $replied->body);
        $quotedLines = array_map(static fn (string $line): string => "> {$line}", $lines);

        return implode("\n", $quotedLines);
    }
}
