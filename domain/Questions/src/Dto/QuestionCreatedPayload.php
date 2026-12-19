<?php

declare(strict_types=1);

namespace Domain\Questions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use Domain\Core\Agents\InboxSubject;
use Domain\Questions\Events\QuestionCreated;
use Domain\Questions\Models\Question;
use Domain\Scripts\Attributes\Help;
use Domain\Scripts\ScriptsDomain;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What a script reads as event when a question is created.
 */
#[RequiresOptionalDomain(ScriptsDomain::class)]
final class QuestionCreatedPayload extends JournalDto
{
    /**
     * @param  int  $number
     * @param  string  $title
     * @param  Option<string>  $inboxId  the chat the question was raised in; none for a question raised outside a chat
     */
    public function __construct(
        #[Help('questions.scripting.question_created_payload.number')]
        public readonly int $number,
        #[Help('questions.scripting.question_created_payload.title')]
        public readonly string $title,
        #[Ulid]
        #[Help('questions.scripting.question_created_payload.inbox_id')]
        public readonly Option $inboxId,
    ) {}

    /**
     * The values of the question and the chat it was raised in, when it was raised in one.
     */
    public static function of(Question $question, QuestionCreated $created): self
    {
        $inboxId = $created->runSubject->flatMap(InboxSubject::inboxIdOf(...));

        return new self($question->number, $question->title, $inboxId);
    }
}
