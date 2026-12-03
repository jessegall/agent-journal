<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\QuestionReminders\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Contracts\Events\Event;

/**
 * A question was answered.
 */
final readonly class QuestionAnswered implements Event
{
    use DefersUntilCommit;

    public function __construct(public string $questionId) {}
}
