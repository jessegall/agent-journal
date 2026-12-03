<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

use App\Bus\Results\DefersUntilCommit;
use Domain\Questions\Contracts\QuestionAnswerNoticeEvent;

/**
 * The asker read its question after it was answered, so the answer reached it.
 */
final readonly class QuestionAnswerRead implements QuestionAnswerNoticeEvent, QuestionEvent
{
    use DefersUntilCommit;

    public function __construct(public string $noticeId, public string $questionId) {}
}
