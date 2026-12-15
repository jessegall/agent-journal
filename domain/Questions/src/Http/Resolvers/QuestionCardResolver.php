<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Questions\Data\QuestionCardData;
use Domain\Questions\Http\Requests\QuestionRequest;
use Override;

/**
 * Builds the card of the question the address names, which its page answers it with as the chat does.
 *
 * @implements PageResolver<QuestionCardData>
 */
final readonly class QuestionCardResolver implements PageResolver
{
    public function __construct(private QuestionRequest $request) {}

    /**
     * The question's card: why it is asked, and its answer or the address that answers it.
     */
    #[Override]
    public function resolve(): QuestionCardData
    {
        return QuestionCardData::fromQuestion($this->request->record());
    }
}
