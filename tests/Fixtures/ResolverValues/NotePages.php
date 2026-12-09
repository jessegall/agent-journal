<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverValues;

use App\Http\Attributes\DataResolver;
use Inertia\MergeProp;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\InertiaLazy;

/**
 * A resolver that wraps its value, and a page typed once with a bare Lazy and once with the kind that says when.
 */
final class NoteTitleResolver extends Resolver
{
    public function resolve(): Lazy
    {
        return Lazy::inertia(fn () => 'title');
    }
}

final class NoteBodyResolver extends Resolver
{
    public function resolve(): string
    {
        return 'body';
    }
}

final class NoteTagsResolver extends Resolver
{
    public function resolve(): object
    {
        return new MergeProp(['tags']);
    }
}

final class NotePage
{
    public function __construct(
        #[DataResolver(NoteTitleResolver::class)]
        public Lazy|string $title,
        #[DataResolver(NoteBodyResolver::class)]
        public InertiaLazy|string $body,
    ) {}
}
