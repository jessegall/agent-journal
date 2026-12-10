<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Documents\Data\DocumentFeedbackSectionData;
use Domain\Documents\Http\Requests\DocumentPageRequest;
use Domain\Documents\Http\Support\DocumentFeedbackOffer;
use Illuminate\Container\Attributes\Scoped;

/**
 * Who the document's feedback may be asked of, and where the ask is sent; read when a feedback menu opens.
 *
 * @extends PageDataResolver<DocumentFeedbackSectionData>
 */
#[Scoped]
final class DocumentFeedbackChoicesDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly DocumentPageRequest $request,
        private readonly DocumentFeedbackOffer $feedback,
    ) {}

    protected function resolveValue(): DocumentFeedbackSectionData
    {
        return $this->feedback->of($this->request->targetNumber());
    }
}
