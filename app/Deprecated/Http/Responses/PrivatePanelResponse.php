<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Responses;

use Illuminate\Http\JsonResponse;
use Spatie\LaravelData\Data;
use App\Deprecated\Http\Responses\PrivateResponseHeaderSet;

/**
 * The answer of a read any page makes, a record panel or a named lookup: JSON the browser never stores or shares.
 *
 * @deprecated
 */
final class PrivatePanelResponse
{
    public static function for(Data $record): JsonResponse
    {
        return new JsonResponse($record, headers: ['Cache-Control' => PrivateResponseHeaderSet::NOT_STORED]);
    }
}
