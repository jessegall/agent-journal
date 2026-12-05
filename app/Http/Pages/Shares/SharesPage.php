<?php

declare(strict_types=1);

namespace App\Http\Pages\Shares;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\PageObject;
use App\Http\Pages\Shares\Resolvers\ShareFiltersResolver;
use App\Http\Pages\Shares\Resolvers\ShareListResolver;
use App\Http\View\Sharing\ShareList;
use App\Sharing\Data\ShareFiltersData;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Shares page: the owner's shares and proposals by the filters, newest first, a page at a time, with their gateways.
 * No address is ever read for the list.
 */
#[TypeScript]
final class SharesPage extends PageObject
{
    public const string COMPONENT = 'sharing/Index';

    public function __construct(
        #[Resolver(ShareFiltersResolver::class)]
        public readonly ClosureLazy|ShareFiltersData $filters,
        #[Resolver(ShareListResolver::class)]
        public readonly ClosureLazy|ShareList $shares,
    ) {}

    public function title(): string
    {
        return 'Shares';
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function tabTitle(): string
    {
        return $this->title();
    }
}
