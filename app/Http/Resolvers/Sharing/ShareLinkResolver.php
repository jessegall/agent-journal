<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Sharing;

use App\Actors\Contracts\CurrentActor;
use App\Http\Pages\Resolver;
use App\Http\Requests\Sharing\ShareRequest;
use App\Sharing\Exceptions\ShareLinkRefused;
use App\Sharing\Support\ShareLinkReader;

/**
 * The address of the requested share, for the current actor to see; refused when the actor holds no such share.
 *
 * @extends Resolver<string>
 */
final class ShareLinkResolver extends Resolver
{
    public function __construct(
        private readonly ShareRequest $request,
        private readonly CurrentActor $actors,
        private readonly ShareLinkReader $links,
    ) {}

    public function resolve(): string
    {
        $link = $this->links->linkFor($this->actors->actor(), $this->request->shareId());

        return $link->getOrThrow(ShareLinkRefused::unknown());
    }
}
