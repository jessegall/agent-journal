<?php

declare(strict_types=1);

namespace App\Http\Controllers\Drafts;

use App\Http\Drafts\Data\DraftRepliesInput;
use App\Http\Loaders\Drafts\DraftRecordLoader;
use App\Http\Responses\PrivateResponseHeaderSet;
use Illuminate\Http\JsonResponse;

final readonly class DraftPreviewController
{
    public function __construct(private DraftRecordLoader $reader) {}

    public function __invoke(DraftRepliesInput $input): JsonResponse
    {
        return new JsonResponse(($this->reader)($input), headers: ['Cache-Control' => PrivateResponseHeaderSet::NOT_STORED]);
    }
}
