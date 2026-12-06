<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerRecordAnswers;

use App\Inboxes\Models\Inbox;

/**
 * Answers with the record itself, which passes.
 */
final class RecordAnswerHandler
{
    public function handle(Inbox $inbox): Inbox
    {
        return $inbox;
    }
}
