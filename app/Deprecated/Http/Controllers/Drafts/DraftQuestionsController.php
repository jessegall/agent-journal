<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Drafts;

use App\Deprecated\Http\Drafts\Data\DraftQuestionsInput;
use App\Deprecated\Http\Drafts\DraftQuestionsRead;
use App\Deprecated\Http\Responses\PrivatePanelResponse;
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
