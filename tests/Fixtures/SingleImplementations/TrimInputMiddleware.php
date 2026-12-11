<?php

declare(strict_types=1);

namespace Tests\Fixtures\SingleImplementations;

use Tests\Fixtures\SingleImplementations\Contracts\RequestMiddleware;

/**
 * The only request step so far, named for what it does rather than for its contract.
 */
final readonly class TrimInputMiddleware implements RequestMiddleware
{
    public function handle(string $request): string
    {
        return trim($request);
    }
}
