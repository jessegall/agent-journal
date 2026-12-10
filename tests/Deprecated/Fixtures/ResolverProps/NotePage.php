<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverProps;

use App\Http\Attributes\DataResolver;
use App\Deprecated\Http\Enums\PageData;
use Inertia\AlwaysProp;
use Inertia\DeferProp;
use Inertia\LiveProp;
use Inertia\MergeProp;
use Inertia\OnceProp;
use Inertia\OptionalProp;
use Inertia\ScrollProp;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\LaravelData\Support\Lazy\InertiaDeferred;
use Spatie\LaravelData\Support\Lazy\InertiaLazy;

/**
 * A page with one property of each prop kind, filled by the same resolver, and a list of lines Inertia's scroll grows.
 */
final class NotePage extends Data
{
    public function __construct(
        #[DataResolver(NoteTitleResolver::class)]
        public readonly string $title,
        #[DataResolver(NoteTitleResolver::class)]
        public readonly ClosureLazy|string $closureTitle,
        #[DataResolver(NoteTitleResolver::class)]
        public readonly InertiaLazy|string $inertiaTitle,
        #[DataResolver(NoteTitleResolver::class)]
        public readonly InertiaDeferred|string $deferredTitle,
        #[DataResolver(NoteTitleResolver::class)]
        public readonly OptionalProp|string $optionalTitle,
        #[DataResolver(NoteTitleResolver::class)]
        public readonly DeferProp|string $deferValueTitle,
        #[DataResolver(NoteTitleResolver::class)]
        public readonly OnceProp|string $onceTitle,
        #[DataResolver(NoteTitleResolver::class)]
        public readonly MergeProp|string $mergeTitle,
        #[DataResolver(NoteTitleResolver::class)]
        public readonly AlwaysProp|string $alwaysTitle,
        #[DataResolver(NoteTitleResolver::class)]
        public readonly LiveProp|string $liveTitle,
        #[DataResolver(NoteTitleResolver::class)]
        public readonly DeferProp|string $deferredMergeTitle,
        #[DataResolver(NoteTitleResolver::class, invalidatedBy: [PageData::Services])]
        public readonly LiveProp|string $followedTitle,
        #[DataResolver(NoteTitleResolver::class, invalidatedBy: [PageData::Services], deferGroup: 'notes')]
        public readonly DeferProp|string $followedDeferredTitle,
        /** @var ScrollProp<array{lines: list<string>, next: string}>|array{lines: list<string>, next: string} */
        #[DataResolver(NoteLinesResolver::class)]
        public readonly ScrollProp|array $lines,
    ) {}
}
