<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Terminal;

use App\Deprecated\Http\Projects\TerminalBundle;
use Illuminate\Http\JsonResponse;

/**
 * Gives a linked folder's stub the launcher bundle the journal serves, so it downloads one only when it changed.
 *
 * @deprecated
 */
final readonly class TerminalBundleVersionController
{
    public function __invoke(TerminalBundle $bundle): JsonResponse
    {
        return new JsonResponse($bundle->version(), 200, ['Cache-Control' => 'no-store']);
    }
}
