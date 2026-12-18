<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Option;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ScrollListData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Core\Inboxes\Http\Requests\InboxRequest;
use Domain\Core\Inboxes\Models\Message;
use Override;

/**
 * One page of the messages of the inbox the page shows.
 *
 * @implements PageResolver<ScrollListData>
 */
final readonly class InboxMessagesDataResolver implements PageResolver
{
    /**
     * The most messages one page shows; scrolling down reads the next page.
     */
    private const int PAGE_LIMIT = 50;

    /**
     * The query value that names the page of messages, apart from the list's own page.
     */
    private const string PAGE_NAME = 'messages_page';

    public function __construct(
        private InboxRequest $request,
        private ActorNameReader $names,
    ) {}

    /**
     * The page of messages the visit names, the newest when it names none, each with its author's name.
     */
    #[Override]
    public function resolve(): ScrollListData
    {
        $inbox = $this->request->record();
        $memberIds = $inbox->memberActorIds();
        $authorNames = $this->names->namesOf($memberIds);

        $page = $inbox->newestMessages()
            ->simplePaginate(self::PAGE_LIMIT, pageName: self::PAGE_NAME)
            ->through(static fn (Message $message): ReaderLineData => self::lineOf($message, $authorNames));

        return ScrollListData::ofPage(__('inboxes.inbox_messages.title'), $page);
    }

    /**
     * The message as a line of its inbox's reader: its text, noted with its author and number.
     *
     * @param  Message  $message
     * @param  array<string, string>  $authorNames  the names of the members who write, by actor id
     * @return ReaderLineData
     */
    private static function lineOf(Message $message, array $authorNames): ReaderLineData
    {
        $author = Option::fromArraysValue($authorNames, $message->actor_id)->getOrElse($message->actor_id);
        $note = __('inboxes.inbox_messages.line_note', ['author' => $author, 'number' => $message->number]);

        return ReaderLineData::withNote($message->body, $note);
    }
}
