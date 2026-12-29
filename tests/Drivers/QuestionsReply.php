<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Drivers\DisposableAgents\Attributes\MayBeEmpty;
use App\Engine\Drivers\DisposableAgents\Reply;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * A reply with a list of texts and a list of questions.
 */
final class QuestionsReply extends Reply
{
    /**
     * @param  list<string>  $points
     * @param  list<AskedQuestion>  $questions
     */
    public function __construct(
        #[MayBeEmpty]
        public readonly string $about,
        public readonly array $points,
        #[Max(3)]
        public readonly array $questions,
    ) {}
}
