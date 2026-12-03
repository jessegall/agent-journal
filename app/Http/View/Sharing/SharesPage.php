<?php

declare(strict_types=1);

namespace App\Http\View\Sharing;

use App\Http\Pages\Attributes\Resolver;
use App\Sharing\Data\ShareFiltersData;
use App\Sharing\Resolvers\ShareFiltersResolver;
use App\Sharing\Resolvers\ShareListResolver;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Shares page: the owner's shares and proposals by the filters, newest first, a page at a time, with their gateways.
 * No address is ever read for the list.
 */
#[TypeScript]
final class SharesPage extends Data
{
    public function __construct(
        #[Resolver(ShareFiltersResolver::class)]
        public readonly ShareFiltersData $filters,
        #[Resolver(ShareListResolver::class)]
        public readonly ShareList $shares,
    ) {}
    public function title(): string
    {
        return 'Shares';
    }
}
