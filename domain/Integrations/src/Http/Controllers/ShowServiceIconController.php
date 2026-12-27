<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use Domain\Integrations\Http\Requests\ShowServiceIconRequest;
use Illuminate\Http\Response;

/**
 * Shows the icon of a service as the journal keeps it.
 */
final readonly class ShowServiceIconController
{
    /**
     * The image, which a browser may keep.
     */
    public function __invoke(ShowServiceIconRequest $request): Response
    {
        $icon = $request->icon();

        return new Response($icon->image(), Response::HTTP_OK, $icon->headers());
    }
}
