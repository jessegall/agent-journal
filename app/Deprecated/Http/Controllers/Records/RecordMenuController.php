<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Records;

use App\Deprecated\Http\Navigation\Layout\Data\RecordMenuTargetData;
use App\Deprecated\Http\Navigation\Support\RecordMenuLoader;
use App\Deprecated\Http\Responses\PrivateResponseHeaderSet;
use Illuminate\Http\JsonResponse;

/**
 * @deprecated
 */
final readonly class RecordMenuController
{
    public function __construct(private RecordMenuLoader $reader) {}

    public function __invoke(RecordMenuTargetData $input): JsonResponse
    {
        return new JsonResponse(($this->reader)($input), headers: ['Cache-Control' => PrivateResponseHeaderSet::NOT_STORED]);
    }
}
