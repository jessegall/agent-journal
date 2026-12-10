<?php

declare(strict_types=1);

namespace App\Http\Controllers\Receipts;

use App\Http\Receipts\WriteReceiptDataResolver;
use App\Http\Responses\PrivateResponseHeaderSet;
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
