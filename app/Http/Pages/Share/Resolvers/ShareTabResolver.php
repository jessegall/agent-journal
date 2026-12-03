<?php

declare(strict_types=1);

namespace App\Http\Pages\Share\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Sharing\ShareRequest;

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
