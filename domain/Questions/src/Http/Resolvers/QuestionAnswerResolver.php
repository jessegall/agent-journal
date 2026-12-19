<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Questions\Data\QuestionAnswerData;
use Domain\Questions\Http\Requests\QuestionRequest;
use Override;

/**
 * Builds the card of the question the address names, which its page answers it with as the chat does.
 *
 * @implements PageResolver<QuestionAnswerData>
 */
final readonly class QuestionAnswerResolver implements PageResolver
{
    public function __construct(private QuestionRequest $request) {}

    /**
     * Why the question was put, and its answer or where one is sent.
     */
    #[Override]
    public function resolve(): QuestionAnswerData
    {
        return QuestionAnswerData::from($this->request->record());
    }
}
