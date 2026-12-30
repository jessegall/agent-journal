<?php

declare(strict_types=1);

namespace Domain\Questions\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Questions\Models\Question;

/**
 * Takes back the notice of a question that the parent of its asker has not been shown yet.
 */
final readonly class WithdrawQuestionNotice implements Job
{
    public function __construct(public string $questionId, public string $parentActorId) {}

    /**
     * Withdraws the notice the question holds for the agent; nothing when it was shown already.
     */
    public function handle(AgentsApi $agents): void
    {
        $record = RecordReference::to(Question::class, $this->questionId);

        $agents->withdrawNotices($this->parentActorId, [$record->toText()]);
    }
}
