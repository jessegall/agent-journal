<?php

declare(strict_types=1);

namespace App\Http\Pages\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Sharing\ShareRequest;
use App\Sharing\Models\Share;
use Illuminate\Container\Attributes\Scoped;

/**
 * The share the share page's address names, read once for the request however many of the page's parts ask for it.
 *
 * @extends PageDataResolver<Share>
 */
#[Scoped]
final class ShareDataResolver extends PageDataResolver
{
    private Share|null $share = null;

    public function __construct(private readonly ShareRequest $request) {}

    protected function resolveValue(): Share
    {
        return $this->share ??= $this->request->share();
    }
}
