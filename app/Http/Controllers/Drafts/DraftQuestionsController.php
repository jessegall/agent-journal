<?php

declare(strict_types=1);

namespace App\Http\Controllers\Drafts;

use App\Http\Drafts\Data\DraftQuestionsInput;
use App\Http\Drafts\DraftQuestionsRead;
use App\Http\Responses\PrivatePanelResponse;
use Illuminate\Http\JsonResponse;

/**
 * @deprecated
 */
final readonly class DraftQuestionsController
{
    public function __construct(private DraftQuestionsRead $reader) {}

    public function __invoke(DraftQuestionsInput $input): JsonResponse
    {
        return PrivatePanelResponse::for($this->reader->of($input));
    }
}
