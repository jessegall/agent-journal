<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sharing;

use App\Actors\Contracts\CurrentActor;
use App\Http\Requests\Sharing\ShareRequest;
use App\Http\Responses\PageActionResponses;
use App\Sharing\Exceptions\ShareLinkRefused;
use App\Sharing\Support\ShareLinkReader;
use Illuminate\Http\RedirectResponse;

/**
 * The owner's deliberate reveal of a share's public address, never kept in a page: the share window gets it as a
 * one-time flash beside the page it shows again.
 */
final readonly class RevealShareLinkController
{
    /**
     * The flash key the share window reads the revealed address from.
     */
    public const string REVEALED_LINK = 'revealedLink';

    public function __invoke(
        ShareRequest $request,
        CurrentActor $actors,
        ShareLinkReader $links,
        PageActionResponses $responses,
    ): RedirectResponse {
        $url = $links->linkFor($actors->actor(), $request->shareId())->getOrThrow(ShareLinkRefused::unknown());

        return $responses->backWith(self::REVEALED_LINK, $url);
    }
}
