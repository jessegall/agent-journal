<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Http\Navigation\Contracts\DeclaredPageCatalogue;
use App\Inboxes\Models\Inbox;
use App\Deprecated\Notifications\Contracts\NotificationTargetQuery;
use App\Deprecated\Notifications\Dtos\NotificationLink;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use App\Deprecated\Support\IdList;
use Domain\Questions\Dtos\QuestionSummary;
use Domain\Questions\Models\Question;
use Domain\Questions\Resolvers\QuestionResolver;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * A question's notification opens the chat of the inbox it was asked in, where its card waits for the answer.
 *
 * @deprecated
 */
final readonly class QuestionNotificationTargetSource implements NotificationTargetQuery
{
    private const string CHAT_PAGE = 'chat.show';

    public function __construct(
        private DeclaredPageCatalogue $pages,
        private CurrentActor $actors,
    ) {}

    /**
     * Links only the questions of inboxes the reader is attached to; any other reads as missing.
     */
    public function linksFor(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $found = QuestionResolver::collection($flatIds)->resolve();
        $questions = [...$found->map(static fn (Question $question) => $question->summary)->values()];

        $attached = $this->attachedInboxIds($questions);

        return $this->linksOfAttached($questions, $attached);
    }

    /**
     * The links of the questions whose inbox the reader is attached to.
     *
     * @param  list<QuestionSummary>  $questions
     * @param  list<string>  $attached
     * @return array<string, NotificationLink>
     */
    private function linksOfAttached(array $questions, array $attached): array
    {
        $links = [];

        foreach ($questions as $question) {
            if (! $this->isAttachedInbox($question, $attached)) {
                continue;
            }

            $arguments = ['chat' => $question->inboxId];

            $links[$question->id] = NotificationLink::toPage(
                $this->pages,
                self::CHAT_PAGE,
                $arguments,
                $question->firstLine,
                $question->projectId,
            );
        }

        return $links;
    }

    public function disclosesMissing(): bool
    {
        return false;
    }

    /**
     * The ids of the questions' inboxes the caller is attached to.
     *
     * @param  list<QuestionSummary>  $questions
     * @return list<string>
     */
    private function attachedInboxIds(array $questions): array
    {
        $questionInboxes = array_map(fn (QuestionSummary $question) => $question->inboxId, $questions);
        $unique = array_unique($questionInboxes);
        $inboxIds = array_values($unique);

        $actor = $this->actors->actor();
        $resolved = InboxResolver::collection($inboxIds)->resolve();
        $inboxes = EloquentCollection::make($resolved->all());
        $inboxes->load('activeMembers');
        $attached = $inboxes->filter(static fn (Inbox $inbox) => $inbox->hasActiveMember($actor));

        return array_values($attached->modelKeys());
    }

    /**
     * @param  list<string>  $attached
     */
    private function isAttachedInbox(QuestionSummary $question, array $attached): bool
    {
        return in_array($question->inboxId, $attached, true);
    }
}
