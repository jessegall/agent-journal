<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

use Domain\Questions\Contracts\QuestionAnswerNoticeEvent;

/**
 * The asker read its question after it was answered, so the answer reached it.
 *
 * @deprecated
 */
final readonly class QuestionAnswerRead implements QuestionAnswerNoticeEvent, QuestionEvent
{
    public function __construct(public string $noticeId, public string $questionId) {}
}
