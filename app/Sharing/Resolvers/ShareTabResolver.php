<?php

declare(strict_types=1);

namespace App\Sharing\Resolvers;

use App\Http\Requests\Sharing\ShareRequest;
use App\Resolvers\Resolver;

/**
 * The tab the share page was opened at.
 *
 * @extends Resolver<string>
 */
final class ShareTabResolver extends Resolver
{
    public function __construct(private readonly ShareRequest $request) {}

    public function resolve(): string
    {
        return $this->request->chosenTab('share');
    }
}
