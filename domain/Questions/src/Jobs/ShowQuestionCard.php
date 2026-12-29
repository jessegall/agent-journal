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
 * Shows a changed question on the cards that stand in chats.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ShowQuestionCard implements Job
{
    public function __construct(public string $questionId) {}

    /**
     * Shows every card of the question anew.
     */
    public function handle(ChatApi $chat): void
    {
        $chat->showRecordCards(RecordReference::to(Question::class, $this->questionId));
    }
}
