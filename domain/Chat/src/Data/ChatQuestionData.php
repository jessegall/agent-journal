<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Models\Question;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A question an agent asked in the chat, as its card shows it: what it asks, why, its answer once given, and where
 * an answer is sent.
 */
#[TypeScript]
final class ChatQuestionData extends JournalData
{
    /**
     * @param  Option<string>  $answer
     */
    public function __construct(
        public readonly int $number,
        public readonly string $title,
        public readonly string $context,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $answer,
        public readonly bool $isOpen,
        public readonly string $answerUrl,
    ) {}

    /**
     * The card of a question asked in the chat.
     */
    public static function ofQuestion(Question $question, string $inboxId): self
    {
        $isOpen = $question->status === QuestionStatus::Open;
        $answerUrl = route('chats.questions.answer', [$inboxId, $question->id]);

        $answer = $question->answer;

        return new self(
            $question->number,
            $question->title,
            $question->context,
            $answer,
            $isOpen,
            $answerUrl,
        );
    }
}
