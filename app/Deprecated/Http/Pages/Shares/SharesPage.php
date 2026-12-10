<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Shares;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Pages\PageObject;
use App\Deprecated\Http\Pages\Shares\Resolvers\ShareFiltersDataResolver;
use App\Deprecated\Http\Pages\Shares\Resolvers\SharesDataResolver;
use App\Deprecated\Http\View\Sharing\ShareList;
use App\Deprecated\Sharing\Data\ShareFiltersData;
use Inertia\ScrollProp;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Shares page: the owner's shares and proposals by the filters, newest first, a page at a time, with their gateways.
 * No address is ever read for the list.
 *
 * @deprecated
 */
#[TypeScript]
final class SharesPage extends PageObject
{
    public const string COMPONENT = 'sharing/Index';

    /** @param ScrollProp<ShareList>|ShareList $shares */
    public function __construct(
        #[DataResolver(ShareFiltersDataResolver::class)]
        public readonly ClosureLazy|ShareFiltersData $filters,
        #[DataResolver(SharesDataResolver::class, scrollIdentity: 'id')]
        public readonly ScrollProp|ShareList $shares,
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
