<?php

declare(strict_types=1);

namespace App\Http\Pages\Shares;

use App\Http\Pages\Attributes\Resolver;
use App\Sharing\Data\ShareFiltersData;
use App\Http\Pages\Shares\Resolvers\ShareFiltersResolver;
use App\Http\Pages\Shares\Resolvers\ShareListResolver;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Http\View\Sharing\ShareList;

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
