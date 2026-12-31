<?php

declare(strict_types=1);

namespace Domain\Code\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Support\LineBreakStyle;
use App\Http\Support\SafeMarkdown;
use Domain\Code\Commands\ReopenCodeComment\ReopenCodeCommentCommand;
use Domain\Code\Commands\ReplyToCodeComment\ReplyToCodeCommentCommand;
use Domain\Code\Commands\ResolveCodeComment\ResolveCodeCommentCommand;
use Domain\Code\Data\CodeWordsData;
use Domain\Code\Models\CodeComment;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Support\Collection;

/**
 * Reads the talks about the lines of one file: the comments not dealt with in the chats the viewer may see, each with
 * the answers to its message. The number of queries does not grow with the number of comments.
 */
final readonly class CodeTalkReader
{
    /**
     * The most comments one file shows.
     */
    private const int MOST_COMMENTS = 200;

    /**
     * How far replies to replies are followed.
     */
    private const int DEEPEST_ANSWER = 8;

    public function __construct(
        private CurrentActor $current,
        private InboxesApi $inboxes,
        private ActorNameReader $names,
    ) {}

    /**
     * The comments not dealt with on the file that the viewer may see, the oldest first.
     *
     * @param  string  $projectId
     * @param  string  $path
     * @return Collection<int, CodeComment>
     */
    public function commentsOn(string $projectId, string $path): Collection
    {
        $comments = CodeComment::query()->inProject($projectId)->atPath($path)->unresolved()
            ->oldest('id')->limit(self::MOST_COMMENTS)->get();

        if ($comments->isEmpty()) {
            return $comments;
        }

        $inboxIds = $comments->pluck('inbox_id')->unique()->values()->all();
        $filters = InboxFilters::visibleTo($this->current->actor())->only(...$inboxIds);
        $seenIds = $this->inboxes->findMany($filters)->map(static fn (InboxContract $inbox): string => $inbox->id);

        return $comments->whereIn('inbox_id', $seenIds->all())->values();
    }

    /**
     * Every comment followed by its answers.
     *
     * @param  Collection<int, CodeComment>  $comments
     * @return list<CodeWordsData>
     */
    public function talksOf(Collection $comments): array
    {
        if ($comments->isEmpty()) {
            return [];
        }

        $inboxIds = $comments->pluck('inbox_id')->unique()->values()->all();
        $messageIds = $comments->pluck('message_id')->values()->all();
        $starts = $this->messagesOf(MessageFilters::inInbox($inboxIds)->only(...$messageIds));
        $answers = $this->answersTo($inboxIds, $messageIds);
        $names = $this->namesOf($starts->concat($answers->flatten(1)));
        $words = [];

        foreach ($comments as $comment) {
            foreach ($starts->where('id', $comment->message_id) as $start) {
                $words[] = $this->startOf($comment, $start, $names);

                foreach ($answers->get($comment->message_id, []) as $answer) {
                    $words[] = $this->wordsOf($comment, $answer, $answer->body, $names);
                }
            }
        }

        return $words;
    }

    /**
     * The answers to each comment's message and to their answers, by the id of the comment's message.
     *
     * @param  list<string>  $inboxIds
     * @param  list<string>  $messageIds
     * @return Collection<array-key, Collection<int, MessageContract>>
     */
    private function answersTo(array $inboxIds, array $messageIds): Collection
    {
        $startOf = array_combine($messageIds, $messageIds);
        $asked = $messageIds;
        /**
         * @var Collection<int, MessageContract> $found
         */
        $found = collect();

        foreach (range(1, self::DEEPEST_ANSWER) as $depth) {
            $filters = MessageFilters::inInbox($inboxIds)->answeringAny($asked)->withoutNarration();
            $replies = $this->messagesOf($filters);
            $asked = [];

            foreach ($replies as $reply) {
                if (isset($startOf[$reply->id])) {
                    continue;
                }

                $startOf[$reply->id] = $startOf[$reply->repliesToMessageId->get()];

                $asked[] = $reply->id;

                $found->push($reply);
            }

            if ($asked === []) {
                break;
            }
        }

        return $found->sortBy('number')->values()
            ->groupBy(static fn (MessageContract $reply): string => $startOf[$reply->id]);
    }

    /**
     * The messages the filters keep.
     *
     * @param  MessageFilters  $filters
     * @return Collection<int, MessageContract>
     */
    private function messagesOf(MessageFilters $filters): Collection
    {
        return $this->inboxes->findMessages($filters)->values();
    }

    /**
     * The names of who wrote the messages.
     *
     * @param  Collection<int, MessageContract>  $messages
     * @return array<string, string>
     */
    private function namesOf(Collection $messages): array
    {
        return $this->names->namesOrGone($messages->pluck('actorId')->unique()->values()->all());
    }

    /**
     * The comment as it starts its talk, with the words that find its lines and where to answer and resolve it.
     *
     * @param  CodeComment  $comment
     * @param  MessageContract  $message
     * @param  array<string, string>  $names
     * @return CodeWordsData
     */
    private function startOf(CodeComment $comment, MessageContract $message, array $names): CodeWordsData
    {
        $words = $this->wordsOf($comment, $message, CodeMessageText::wordsOf($message->body), $names);
        $key = $comment->id;

        return new CodeWordsData(
            $key,
            $words->authorName,
            $words->time,
            $words->text,
            $words->html,
            $words->path,
            $words->isQuestion,
            $words->firstLine,
            $comment->quote,
            $comment->quote_before,
            $comment->quote_after,
            $comment->quote_start,
            new Some(ReaderActionAddress::of(ReplyToCodeCommentCommand::class, $key, ReaderActionAddress::QUIET)),
            new Some(ReaderActionAddress::of(ResolveCodeCommentCommand::class, $key, ReaderActionAddress::QUIET)),
            new Some(ReaderActionAddress::of(ReopenCodeCommentCommand::class, $key, ReaderActionAddress::QUIET)),
        );
    }

    /**
     * One message of the talk.
     *
     * @param  CodeComment  $comment
     * @param  MessageContract  $message
     * @param  string  $text
     * @param  array<string, string>  $names
     * @return CodeWordsData
     */
    private function wordsOf(CodeComment $comment, MessageContract $message, string $text, array $names): CodeWordsData
    {
        return new CodeWordsData(
            $message->id,
            $names[$message->actorId],
            $message->createdAt,
            $text,
            SafeMarkdown::htmlOf($text, LineBreakStyle::Kept),
            $comment->path,
            $comment->is_question,
            $comment->first_line,
        );
    }
}
