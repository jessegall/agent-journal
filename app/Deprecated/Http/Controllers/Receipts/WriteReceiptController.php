<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Receipts;

use App\Deprecated\Http\Receipts\WriteReceiptDataResolver;
use App\Deprecated\Http\Responses\PrivateResponseHeaderSet;
use Illuminate\Http\JsonResponse;

/**
 * @deprecated
 */
final readonly class WriteReceiptController
{
    public function __invoke(string $key): JsonResponse
    {
        $status = WriteReceiptDataResolver::forKey($key)->resolve();

        return new JsonResponse($status, $status === null ? 204 : 200, ['Cache-Control' => PrivateResponseHeaderSet::NOT_STORED]);
    }
}
