<?php

declare(strict_types=1);

namespace App\Http\Controllers\Receipts;

use App\Http\Receipts\WriteReceiptResolver;
use Illuminate\Http\JsonResponse;

final readonly class WriteReceiptController
{
    public function __invoke(string $key): JsonResponse
    {
        $status = WriteReceiptResolver::forKey($key)->resolve();

        return new JsonResponse($status, $status === null ? 204 : 200, ['Cache-Control' => 'no-store, private']);
    }
}
