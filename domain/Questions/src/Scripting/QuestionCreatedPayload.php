<?php

declare(strict_types=1);

namespace Domain\Questions\Scripting;

use App\Engine\Data\JournalDto;
use App\Engine\Scripting\Attributes\Help;
use Domain\Core\Agents\Turns\InboxSubject;
use Domain\Questions\Events\QuestionCreated;
use Domain\Questions\Models\Question;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What a script reads as event when a question is created.
 */
final class QuestionCreatedPayload extends JournalDto
{
    public function __construct(
        #[Help('questions.scripting.question_created_payload.number')]
        public readonly int $number,
        #[Help('questions.scripting.question_created_payload.title')]
        public readonly string $title,
        #[Ulid]
        #[Help('questions.scripting.question_created_payload.inbox_id')]
        public readonly string $inboxId,
    ) {}

    /**
     * The values of the question and the chat it was raised in; an empty chat id for a question raised outside a chat.
     */
    public static function of(Question $question, QuestionCreated $created): self
    {
        $inboxId = $created->runSubject->flatMap(InboxSubject::inboxIdOf(...))->getOrElse('');

        return new self($question->number, $question->title, $inboxId);
    }
}
