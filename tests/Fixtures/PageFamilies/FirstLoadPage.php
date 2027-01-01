<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageFamilies;

use App\Engine\Options\Option;
use App\Http\Pages\PageObject;
use Carbon\CarbonImmutable;
use Inertia\AlwaysProp;
use Inertia\DeferProp;
use Inertia\LiveProp;
use Inertia\OnceProp;
use Inertia\OptionalProp;
use Inertia\ScrollProp;
use Override;
use Spatie\LaravelData\Optional as LeftOut;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * A page with a value of every type a page may declare one with.
 */
final class FirstLoadPage extends PageObject
{
    public string $plain;

    public ClosureLazy|string $lazy;

    public string|ClosureLazy|null $nullable;

    public LiveProp|string $live;

    public LiveProp|ClosureLazy|string $lazyOrLive;

    /** @phpstan-var ScrollProp<string>|string */
    public ScrollProp|string $scrolled;

    public OnceProp|string $once;

    public AlwaysProp|string $always;

    /** @var LiveProp|list<string> */
    #[TypeScriptType('string[]')]
    public LiveProp|array $liveList;

    public OptionalProp|string $optional;

    public DeferProp|string $deferred;

    public LiveProp|OptionalProp|string $liveOrOptional;

    public ClosureLazy|DeferProp|string $lazyOrDeferred;

    /** @var OptionalProp|list<string> */
    #[TypeScriptType('string[]')]
    public OptionalProp|array $optionalList;

    public LeftOut|string $leftOut;

    #[Optional]
    public ClosureLazy|string $marked;

    /** @var Option<CarbonImmutable> */
    public Option $publishedAt;

    #[Override]
    public function component(): string
    {
        return 'words/Index';
    }
}
