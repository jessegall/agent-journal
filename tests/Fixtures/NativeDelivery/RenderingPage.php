<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery;

use App\Http\Pages\PageObject;
use Illuminate\Http\JsonResponse;

/**
 * Rebuilds its own response instead of leaving it to JournalController::renderPage.
 */
final class RenderingPage extends PageObject
{
    public function __construct(public readonly string $name) {}

    public function component(): string
    {
        return 'native/Rendering';
    }

    public function toResponse($request): JsonResponse
    {
        return response()->json(['name' => $this->name]);
    }
}
