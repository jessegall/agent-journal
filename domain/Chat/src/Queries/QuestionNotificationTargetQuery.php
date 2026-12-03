<?php

declare(strict_types=1);

namespace Domain\Chat\Queries;

use App\Actors\Contracts\CurrentActor;
use App\Http\Navigation\Contracts\DeclaredPages;
use App\Inboxes\Models\InboxMember;
use App\Notifications\Contracts\NotificationTargetQuery;
use App\Notifications\Data\NotificationLink;
use App\Projects\Data\ProjectSelection;
use Domain\Questions\Contracts\QuestionSummaryReader;
use Domain\Questions\Data\QuestionSummary;

/**
 * A question's notification opens the chat of the inbox it was asked in, where its card waits for the answer.
 */
final readonly class QuestionNotificationTargetQuery implements NotificationTargetQuery
{
    private const string CHAT_PAGE = 'chat.conversation';

    public function __construct(
        private DeclaredPages $pages,
        private QuestionSummaryReader $questions,
        private CurrentActor $actors,
    ) {}

    /**
     * Links only the questions of inboxes the reader is attached to; any other reads as missing.
     */
    public function linksFor(array $ids): array
    {
        $questions = $this->questions->byIds($ids);

        $inboxIds = array_values(
            array_unique(array_map(fn (QuestionSummary $question) => $question->inboxId, $questions)),
        );

        $attached = InboxMember::query()
            ->active()
            ->ofActor($this->actors->actor())
            ->ofInboxes($inboxIds)
            ->pluck('inbox_id')
            ->all();

        $links = [];

        foreach ($questions as $question) {
            if (! in_array($question->inboxId, $attached, true)) {
                continue;
            }

            $url = $this->pages->addressOf(self::CHAT_PAGE, [
                'inbox' => $question->inboxId,
                ProjectSelection::ADDRESS_PARAMETER => $question->projectId,
            ]);

            $links[$question->id] = new NotificationLink(
                $question->firstLine,
                $url,
            );
        }

        return $links;
    }

    public function disclosesMissing(): bool
    {
        return false;
    }
}
