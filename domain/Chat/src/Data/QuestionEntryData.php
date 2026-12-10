<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Deprecated\Actors\ActorReference;
use Domain\Questions\Support\ShownQuestion;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A question as its chat card shows it, with the answer once there is one; only its target may answer it.
 *
 * @deprecated
 */
#[TypeScript]
final class QuestionEntryData extends Data
{
    /**
     * @param  list<string>  $options
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $text,
        public readonly string $type,
        public readonly array $options,
        public readonly string $target,
        public readonly string|null $answer,
        public readonly bool $canAnswer,
    ) {}

    /**
     * A question's card: only its target may answer it, and only while it has no answer.
     */
    public static function questionEntryOf(ShownQuestion $question, ActorReference $viewer): self
    {
        $target = ActorReference::fromStored($question->targetType, $question->targetId);

        return self::from([
            'id' => $question->id,
            'text' => $question->text,
            'type' => $question->type,
            'options' => $question->options,
            'target' => $target->text(),
            'answer' => $question->answer,
            'canAnswer' => $question->answer === null && $target->isSameAs($viewer),
        ]);
    }
}
