<?php

declare(strict_types=1);

namespace Domain\Chat\Queries;

use App\Actors\Contracts\CurrentActor;
use App\Http\Navigation\Contracts\DeclaredPageCatalogue;
use App\Notifications\Contracts\NotificationTargetQuery;
use App\Notifications\Dtos\NotificationLink;
use App\Resolvers\Inboxes\InboxResolver;
use Domain\Questions\Contracts\QuestionSummaryReader;
use Domain\Questions\Dtos\QuestionSummary;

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

        $questionInboxes = array_map(fn (QuestionSummary $question) => $question->inboxId, $questions);
        $unique = array_unique($questionInboxes);
        $inboxIds = array_values($unique);

        $attached = InboxResolver::attachedIdsAmong($this->actors->actor(), $inboxIds)->resolve();

        $links = [];

        foreach ($questions as $question) {
            if (! $this->isAttachedInbox($question, $attached)) {
                continue;
            }

            $url = $this->pages->addressOf(self::CHAT_PAGE, ['chat' => $question->inboxId]);

            $links[$question->id] = new NotificationLink(
                $question->firstLine,
                $url,
                $question->projectId,
            );
        }

        return $links;
    }

    public function disclosesMissing(): bool
    {
        return false;
    }

    /** @param  array<array-key, mixed>  $attached */
    private function isAttachedInbox(\Domain\Questions\Dtos\QuestionSummary $question, array $attached): bool
    {
        return in_array($question->inboxId, $attached, true);
    }
}
