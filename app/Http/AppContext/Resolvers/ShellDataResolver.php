<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Http\AppContext\ShellData;
use App\Http\Pages\Contracts\PageResolver;
use Illuminate\Routing\UrlGenerator;
use Override;

/**
 * The texts and addresses of the frame around every page.
 *
 * @implements PageResolver<ShellData>
 */
final readonly class ShellDataResolver implements PageResolver
{
    public function __construct(private UrlGenerator $urls) {}

    /**
     * The frame's texts, with the sign-out address.
     */
    #[Override]
    public function resolve(): ShellData
    {
        $signOut = $this->urls->route('logout', absolute: false);

        return ShellData::withSignOut($signOut);
    }
}
