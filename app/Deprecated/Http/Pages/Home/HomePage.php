<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Home;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Pages\Home\Data\HomeFigureData;
use App\Deprecated\Http\Pages\Home\Data\HomeNeedData;
use App\Deprecated\Http\Pages\Home\Data\HomeUnreadData;
use App\Deprecated\Http\Pages\Home\Resolvers\HomeFiguresDataResolver;
use App\Deprecated\Http\Pages\Home\Resolvers\HomeHeadlineDataResolver;
use App\Deprecated\Http\Pages\Home\Resolvers\HomeNeedsDataResolver;
use App\Deprecated\Http\Pages\Home\Resolvers\HomeUnreadDataResolver;
use App\Deprecated\Http\Pages\PageObject;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Home page when no first page of its own is chosen: it holds nothing of its own beyond its tab title.
 *
 * @deprecated
 */
#[TypeScript]
final class HomePage extends PageObject
{
    public const string COMPONENT = 'home/Index';

    #[DataResolver(HomeHeadlineDataResolver::class)]
    public string $headline;

    /**
     * @var ClosureLazy|list<HomeNeedData>
     */
    #[DataCollectionOf(HomeNeedData::class)]
    #[DataResolver(HomeNeedsDataResolver::class)]
    public ClosureLazy|array $needs;

    /**
     * @var ClosureLazy|list<HomeFigureData>
     */
    #[DataCollectionOf(HomeFigureData::class)]
    #[DataResolver(HomeFiguresDataResolver::class)]
    public ClosureLazy|array $figures;

    #[DataResolver(HomeUnreadDataResolver::class)]
    public ClosureLazy|HomeUnreadData|Optional $unread;

    /**
     * Today, as Home's briefing opens.
     */
    #[Computed]
    public string $date {
        get => CarbonImmutable::now()->format('l j F');
    }

    #[Computed]
    public string $weekLabel {
        get => 'This week';
    }

    #[Computed]
    public string $needsLabel {
        get => 'Needs you';
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function tabTitle(): string
    {
        return 'Home';
    }
}
