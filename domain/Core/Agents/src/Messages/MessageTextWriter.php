<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Uploads\UploadMountResolver;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Core\Inboxes\Resources\UploadResource;
use Illuminate\Support\Collection;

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
     * The messages of one inbox as the reader reads them, one after another, after the line naming the record the inbox is
     * about; each as InboxesApi::messagesOf gives it, with its uploads and the message it answers.
     *
     * @param  string  $inboxId
     * @param  list<MessageResource>  $messages
     * @param  Actor  $reader
     * @return string
     */
    public function textsOf(string $inboxId, array $messages, Actor $reader): string
    {
        $subject = $this->records->lineOf($inboxId);
        $files = $this->filesOf($inboxId, $messages, $reader);
        $texts = [];

        foreach ($messages as $message) {
            $texts[] = self::textOf($message, $files, $subject);
        }

        return implode("\n\n", $texts);
    }

    /**
     * A message as an agent reads it, with the message it answers as Markdown quote lines and its files.
     *
     * @param  MessageResource  $message
     * @param  array<string, string>  $files  each file as the agent reads it, by the upload's id
     * @param  Option<string>  $subject
     * @return string
     */
    private static function textOf(MessageResource $message, array $files, Option $subject = new None()): string
    {
        $origin = __('agents.messages.text.origin', [
            'inbox' => strtoupper($message->inboxId),
            'number' => $message->number,
        ]);

        $uploadIds = $message->uploads->pluck('id')->flip()->all();

        $texts = array_filter([
            $origin,
            ...$subject,
            ...$message->repliesToMessage->map(self::quoteOf(...)),
            $message->body,
            ...array_values(array_intersect_key($files, $uploadIds)),
        ], static fn (string $text): bool => Option::fromValue($text)->isDefined());

        return implode("\n\n", $texts);
    }

    /**
     * The files given with the messages as the reader reads them, by the upload's id.
     *
     * @param  string  $inboxId
     * @param  list<MessageResource>  $messages
     * @param  Actor  $reader
     * @return array<string, string>
     */
    private function filesOf(string $inboxId, array $messages, Actor $reader): array
    {
        $uploads = new Collection($messages)->flatMap->uploads;

        if ($uploads->isEmpty()) {
            return [];
        }

        $readsInContainer = self::readsUploadsInContainer($reader);
        $texts = $this->inboxes->readableTextsOf($inboxId, $uploads->pluck('id')->values()->all());
        $files = [];

        foreach ($uploads as $upload) {
            $heading = $this->headingOf($upload, $readsInContainer);

            $files[$upload->id] = self::attachmentOf($upload, $heading, Option::fromArraysValue($texts, $upload->id));
        }

        return $files;
    }

    /**
     * A file as the agent reads it: a text file whole in a Markdown code block, any other by where the agent opens it.
     *
     * @param  UploadResource  $upload
     * @param  string  $heading
     * @param  Option<string>  $text
     * @return string
     */
    private static function attachmentOf(UploadResource $upload, string $heading, Option $text = new None()): string
    {
        $mark = '```';

        return $text
            ->map(static fn (string $whole): string => "{$heading}:\n{$mark}\n{$whole}\n{$mark}")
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

        return __('agents.messages.text.attachment_of.heading', [
            'upload' => $upload->name,
            'path' => $path,
        ]);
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
