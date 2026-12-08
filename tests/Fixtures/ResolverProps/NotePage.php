<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverProps;

use App\Http\Attributes\ResolvedBy;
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
        #[ResolvedBy(NoteTitleResolver::class)]
        public readonly string $title,
        #[ResolvedBy(NoteTitleResolver::class)]
        public readonly ClosureLazy|string $closureTitle,
        #[ResolvedBy(NoteTitleResolver::class)]
        public readonly InertiaLazy|string $inertiaTitle,
        #[ResolvedBy(NoteTitleResolver::class)]
        public readonly InertiaDeferred|string $deferredTitle,
        #[ResolvedBy(NoteTitleResolver::class)]
        public readonly OptionalProp|string $optionalTitle,
        #[ResolvedBy(NoteTitleResolver::class)]
        public readonly DeferProp|string $deferValueTitle,
        #[ResolvedBy(NoteTitleResolver::class)]
        public readonly OnceProp|string $onceTitle,
        #[ResolvedBy(NoteTitleResolver::class)]
        public readonly MergeProp|string $mergeTitle,
        #[ResolvedBy(NoteTitleResolver::class)]
        public readonly AlwaysProp|string $alwaysTitle,
        #[ResolvedBy(NoteTitleResolver::class)]
        public readonly LiveProp|string $liveTitle,
        #[ResolvedBy(NoteTitleResolver::class)]
        public readonly DeferProp|string $deferredMergeTitle,
        /** @var ScrollProp<array{lines: list<string>, next: string}>|array{lines: list<string>, next: string} */
        #[ResolvedBy(NoteLinesResolver::class)]
        public readonly ScrollProp|array $lines,
    ) {}
}
