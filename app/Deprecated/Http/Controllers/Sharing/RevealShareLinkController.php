<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Sharing;

use App\Deprecated\Http\Resolvers\Sharing\ShareLinkResolver;
use App\Deprecated\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * The owner's deliberate reveal of a share's public address, never kept in a page: the share window gets it as a
 * one-time flash beside the page it shows again.
 *
 * @deprecated
 */
final readonly class RevealShareLinkController
{
    /**
     * The flash key the share window reads the revealed address from.
     */
    public const string REVEALED_LINK = 'revealedLink';

    public function __invoke(
        ShareLinkResolver $link,
        PageActionResponder $responses,
    ): RedirectResponse {
        return $responses->backWith(self::REVEALED_LINK, $link->resolve());
    }
}
