<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Resolvers;

use App\Engine\Actors\CurrentActor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageAddress;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Models\Message;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Str;
use Override;

/**
 * Reads the messages the task comes from, each a link to its place where a page shows it; those of a chat the viewer is
 * not in are left out.
 *
 * @implements PageResolver<ReaderSectionData>
 */
final readonly class TaskMessagesResolver implements PageResolver
{
    /**
     * The characters a line shows of a message.
     */
    private const int SHOWN_CHARACTERS = 140;

    public function __construct(
        private TaskRequest $request,
        private LinkReader $links,
        private InboxesApi $inboxes,
        private CurrentActor $current,
        private Journal $journal,
    ) {}

    /**
     * The messages, the oldest first.
     */
    #[Override]
    public function resolve(): ReaderSectionData
    {
        $task = RecordReference::to(Task::class, $this->request->record()->id);
        $messageIds = $this->links->idsWithSubject($task, Message::class);
        $filters = MessageFilters::acrossInboxes()->only($messageIds)->forActor($this->current->actor());

        return ReaderSectionData::from([
            'title' => __('tasks.reader.messages'),
            'lines' => $this->inboxes->findMessages($filters)->map($this->lineOf(...))->values()->all(),
        ]);
    }

    /**
     * The start of the message and when it was written, linked to the page that shows it when there is one.
     */
    private function lineOf(MessageContract $message): ReaderLineData
    {
        $text = Str::limit(Str::squish($message->body), self::SHOWN_CHARACTERS);
        $time = $message->createdAt->toImmutable();

        foreach ($this->journal->extensions()->implementing(MessageAddress::class)->make() as $page) {
            return ReaderLineData::linkingToWithTime($text, $time, $page->addressOf($message));
        }

        return ReaderLineData::withTime($text, $time);
    }
}
