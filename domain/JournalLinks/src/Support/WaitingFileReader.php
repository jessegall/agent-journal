<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\Core\Inboxes\MessageFilters;
use Domain\JournalLinks\Enums\LinkChangeKind;
use Domain\JournalLinks\Models\JournalLink;
use Illuminate\Support\Collection;

/**
 * Finds the files of the messages the other journal of a link does not have yet, which are the only ones it can ask for.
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
        $messageIds = $link->linkChanges()
            ->where('kind', LinkChangeKind::Written)
            ->pluck('message_id')
            ->unique()
            ->values()
            ->all();

        if ($messageIds === []) {
            return None::create();
        }

        $filters = MessageFilters::inInbox($link->inbox_id->get())->only($messageIds)->withQuoteAndFiles();

        return Option::fromValue($this->inboxes->findMessages($filters)
            ->flatMap(static fn (MessageContract $message): Collection => $message->attachedUploads())
            ->first(static fn (UploadContract $file): bool => $file->id === $fileId));
    }
}
