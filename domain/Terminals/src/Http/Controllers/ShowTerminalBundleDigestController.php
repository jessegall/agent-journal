<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use Domain\Terminals\Http\Requests\TerminalRequest;
use Domain\Terminals\TerminalBundle;
use Illuminate\Http\JsonResponse;

/**
 * The digest of the bundle a linked folder's journal command should run, so it downloads only a bundle it lacks.
 */
final readonly class ShowTerminalBundleDigestController
{
    public function __construct(private TerminalBundle $bundle) {}

    /**
     * Answers the bundle's digest to a request with a linked folder's key.
     */
    public function __invoke(TerminalRequest $request): JsonResponse
    {
        $request->servedProject();

        return new JsonResponse(['digest' => $this->bundle->digest()]);
    }
}
