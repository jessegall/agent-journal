<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverProps;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\Props\DeepMergeProp;
use Inertia\AlwaysProp;
use Inertia\DeferProp;
use Inertia\MergeProp;
use Inertia\OnceProp;
use Inertia\OptionalProp;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\LaravelData\Support\Lazy\InertiaDeferred;
use Spatie\LaravelData\Support\Lazy\InertiaLazy;

/**
 * A page with one property of each prop kind, all filled by the same resolver.
 */
final class NotePage extends Data
{
    public function __construct(
        #[Resolver(NoteTitleResolver::class)]
        public readonly string $title,
        #[Resolver(NoteTitleResolver::class)]
        public readonly ClosureLazy|string $closureTitle,
        #[Resolver(NoteTitleResolver::class)]
        public readonly InertiaLazy|string $inertiaTitle,
        #[Resolver(NoteTitleResolver::class)]
        public readonly InertiaDeferred|string $deferredTitle,
        #[Resolver(NoteTitleResolver::class)]
        public readonly OptionalProp|string $optionalTitle,
        #[Resolver(NoteTitleResolver::class)]
        public readonly DeferProp|string $deferPropTitle,
        #[Resolver(NoteTitleResolver::class)]
        public readonly OnceProp|string $onceTitle,
        #[Resolver(NoteTitleResolver::class)]
        public readonly MergeProp|string $mergeTitle,
        #[Resolver(NoteTitleResolver::class)]
        public readonly DeepMergeProp|string $deepMergeTitle,
        #[Resolver(NoteTitleResolver::class)]
        public readonly AlwaysProp|string $alwaysTitle,
    ) {}
}
