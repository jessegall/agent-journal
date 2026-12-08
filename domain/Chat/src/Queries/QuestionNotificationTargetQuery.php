<?php

declare(strict_types=1);

namespace Domain\Chat\Queries;

use App\Actors\Contracts\CurrentActor;
use App\Http\Navigation\Contracts\DeclaredPageCatalogue;
use App\Inboxes\Models\Inbox;
use App\Notifications\Contracts\NotificationTargetQuery;
use App\Notifications\Dtos\NotificationLink;
use App\Resolvers\Inboxes\InboxResolver;
use Domain\Questions\Contracts\QuestionSummaryReader;
use Domain\Questions\Dtos\QuestionSummary;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * A question's notification opens the chat of the inbox it was asked in, where its card waits for the answer.
 */
final readonly class QuestionNotificationTargetQuery implements NotificationTargetQuery
{
    private const string CHAT_PAGE = 'chat.show';

    public function __construct(

        // ----------[ Resolvers ]----------

        // ----------[ Dependencies ]----------

        private DeclaredPageCatalogue $pages,
        private QuestionSummaryReader $questions,
        private CurrentActor $actors,

    ) {}

    /**
     * Links only the questions of inboxes the reader is attached to; any other reads as missing.
     */
    public function linksFor(array $ids): array
    {
        $questions = $this->questions->byIds($ids);

        $attached = $this->attachedInboxIds($questions);

        $links = [];

        foreach ($questions as $question) {
            if ($this->isAttachedInbox($question, $attached)) {
                $links[$question->id] = $this->linkOf($question);
            }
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
        $resolved = InboxResolver::collection(...$inboxIds)->resolve();
        $inboxes = EloquentCollection::make($resolved->all());
        $inboxes->load('activeMembers');
        $attached = $inboxes->filter(static fn (Inbox $inbox) => $inbox->hasActiveMember($actor));

        return array_values($attached->modelKeys());
    }

    private function linkOf(QuestionSummary $question): NotificationLink
    {
        $url = $this->pages->addressOf(self::CHAT_PAGE, ['chat' => $question->inboxId]);

        return new NotificationLink($question->firstLine, $url, $question->projectId);
    }

    /** @param  list<string>  $attached */
    private function isAttachedInbox(QuestionSummary $question, array $attached): bool
    {
        return in_array($question->inboxId, $attached, true);
    }
}
