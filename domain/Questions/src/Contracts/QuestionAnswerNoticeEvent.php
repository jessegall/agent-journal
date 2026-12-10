<?php

declare(strict_types=1);

namespace Domain\Questions\Contracts;

use App\States\Contracts\Events\Event;

/**
 * A change to a question's answer notice: every event of it implements this, so a listener typed on it receives them all.
 *
 * @deprecated
 */
interface QuestionAnswerNoticeEvent extends Event
{
    public string $noticeId { get; }

    public string $questionId { get; }
}
