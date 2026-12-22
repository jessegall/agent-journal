<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Override;

/**
 * The keys of the side navigation's entries the request's page stands under, its own entry last.
 *
 * @implements PageResolver<list<string>>
 */
final readonly class NavigationCurrentResolver implements PageResolver
{
    public function __construct(private NavigationDataResolver $navigation) {}

    /**
     * The keys of the entries the page stands under.
     *
     * @return list<string>
     */
    #[Override]
    public function resolve(): array
    {
        return $this->navigation->currentKeys();
    }
}
