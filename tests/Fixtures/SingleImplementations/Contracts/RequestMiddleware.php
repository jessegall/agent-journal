<?php

declare(strict_types=1);

namespace Tests\Fixtures\SingleImplementations\Contracts;

/**
 * A step a request passes, of which there are many kinds.
 */
interface RequestMiddleware
{
    public function handle(string $request): string;
}
