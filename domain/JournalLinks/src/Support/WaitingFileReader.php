<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Domains\QueryLimit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\Core\Inboxes\MessageFilters;
use Domain\JournalLinks\Models\JournalLink;

/**
 * Finds the files of the messages the other journal of a link does not have yet, which are the only ones it can
 * request.
 */
final readonly class WaitingFileReader
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * The file with the id; none for one of a message that was delivered, or of any other chat.
     *
     * @param  JournalLink  $link
     * @param  string  $fileId
     * @return Option<UploadContract>
     */
    public function find(JournalLink $link, string $fileId): Option
    {
        foreach (array_chunk($link->changedMessageIds(), QueryLimit::MOST_RECORDS) as $messageIds) {
            $filters = MessageFilters::inInbox($link->inbox_id->get())->only($messageIds)->withQuoteAndFiles();

            $files = $this->inboxes->findMessages($filters)
                ->flatMap(static fn (MessageContract $message): array => $message->attachedUploads()->all());

            foreach (Option::fromValue($files->firstWhere('id', $fileId)) as $found) {
                return new Some($found);
            }
        }

        return new None();
    }
}
