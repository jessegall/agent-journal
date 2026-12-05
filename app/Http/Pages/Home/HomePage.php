<?php

declare(strict_types=1);

namespace App\Http\Pages\Home;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\Home\Data\HomeFigureData;
use App\Http\Pages\Home\Data\HomeNeedData;
use App\Http\Pages\Home\Data\HomeUnreadData;
use App\Http\Pages\Home\Resolvers\HomeFiguresResolver;
use App\Http\Pages\Home\Resolvers\HomeHeadlineResolver;
use App\Http\Pages\Home\Resolvers\HomeNeedsResolver;
use App\Http\Pages\Home\Resolvers\HomeUnreadResolver;
use App\Http\Pages\PageObject;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Home page when no first page of its own is chosen: it holds nothing of its own beyond its tab title.
 */
#[TypeScript]
final class HomePage extends PageObject
{
    public const string COMPONENT = 'home/Index';

    #[Resolver(HomeHeadlineResolver::class)]
    public string $headline;

    /**
     * @var list<HomeNeedData>
     */
    #[Resolver(HomeNeedsResolver::class)]
    #[DataCollectionOf(HomeNeedData::class)]
    public array $needs;

    /**
     * @var list<HomeFigureData>
     */
    #[Resolver(HomeFiguresResolver::class)]
    #[DataCollectionOf(HomeFigureData::class)]
    public array $figures;

    #[Resolver(HomeUnreadResolver::class)]
    public HomeUnreadData|Optional $unread;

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
