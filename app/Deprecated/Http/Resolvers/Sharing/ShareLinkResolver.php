<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Sharing;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Http\Requests\Sharing\ShareRequest;
use App\Deprecated\Sharing\Exceptions\ShareLinkRefused;
use App\Deprecated\Sharing\Support\ShareLinkRevealer;
use App\Deprecated\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The address of the requested share, for the current actor to see; refused when the actor holds no such share.
 *
 * @extends AbstractResolver<string>
 */
#[Scoped]
final class ShareLinkResolver extends AbstractResolver
{
    public function __construct(
        private readonly ShareRequest $request,
        private readonly CurrentActor $actors,
        private readonly ShareLinkRevealer $links,
    ) {}

    protected function resolveValue(): string
    {
        $link = $this->links->linkFor($this->actors->actor(), $this->request->shareId());

        return $link->getOrThrow(ShareLinkRefused::unknown());
    }
}
