<?php

declare(strict_types=1);

namespace App\Http\Controllers\Drafts;

use App\Http\Drafts\Data\DraftRepliesInput;
use App\Http\Drafts\DraftRecordRead;
use App\Http\Responses\PrivatePanelResponse;
use Illuminate\Http\JsonResponse;

/**
 * @deprecated
 */
final readonly class DraftPreviewController
{
    public function __construct(private DraftRecordRead $reader) {}

    public function __invoke(DraftRepliesInput $input): JsonResponse
    {
        return PrivatePanelResponse::for($this->reader->of($input));
    }
}
