<?php

declare(strict_types=1);

namespace App\Http\Controllers\Drafts;

use App\Http\Drafts\Data\DraftQuestionsInput;
use App\Http\Loaders\Drafts\DraftQuestionsLoader;
use App\Http\Responses\PrivateResponseHeaderSet;
use Illuminate\Http\JsonResponse;

final readonly class DraftQuestionsController
{
    public function __construct(private DraftQuestionsLoader $reader) {}

    public function __invoke(DraftQuestionsInput $input): JsonResponse
    {
        return new JsonResponse(($this->reader)($input), headers: ['Cache-Control' => PrivateResponseHeaderSet::NOT_STORED]);
    }
}
