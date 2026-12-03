<?php

declare(strict_types=1);

namespace App\Http\Controllers\Terminal;

use App\Projects\Support\TerminalBundle;
use Illuminate\Http\JsonResponse;

/**
 * Gives a linked folder's stub the launcher bundle the journal serves, so it downloads one only when it changed.
 */
final readonly class TerminalBundleVersionController
{
    public function __invoke(TerminalBundle $bundle): JsonResponse
    {
        return new JsonResponse($bundle->version()->toArray(), 200, ['Cache-Control' => 'no-store']);
    }
}
