<?php

declare(strict_types=1);

namespace Domain\Questions\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Questions\Models\Question;

/**
 * Closes the cards of a question in every chat.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class UndockQuestion implements Job
{
    public function __construct(public string $questionId) {}

    /**
     * Closes every card of the question.
     */
    public function handle(ChatApi $chat): void
    {
        $chat->undockRecord(RecordReference::to(Question::class, $this->questionId));
    }
}
