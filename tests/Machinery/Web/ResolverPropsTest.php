<?php

declare(strict_types=1);

namespace Tests\Machinery\Web;

use App\Http\Attributes\Resolver;
use Inertia\AlwaysProp;
use Inertia\DeferProp;
use Inertia\LiveProp;
use Inertia\MergeProp;
use Inertia\OnceProp;
use Inertia\OptionalProp;
use Inertia\ScrollProp;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\LaravelData\Support\Lazy\InertiaDeferred;
use Spatie\LaravelData\Support\Lazy\InertiaLazy;
use Tests\Fixtures\ResolverProps\NoteLinesResolver;
use Tests\Fixtures\ResolverProps\NotePage;
use Tests\Fixtures\ResolverProps\ResolverCalls;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

/**
 * The Resolver attribute wraps a property's value in the prop type its type names, and makes the resolver only when
 * that prop is sent; a property with no prop type gets the value at once.
 */
#[TestsMachinery(Resolver::class)]
final class ResolverPropsTest extends TestCase
{
    public function test_only_the_plain_property_resolves_when_the_page_is_made(): void
    {
        $page = NotePage::from([]);

        $this->assertSame('Groceries', $page->title);
        $this->assertSame(1, $this->resolverCount());
    }

    public function test_each_property_gets_the_value_type_its_type_names(): void
    {
        $page = NotePage::from([]);

        $this->assertInstanceOf(ClosureLazy::class, $page->closureTitle);
        $this->assertInstanceOf(InertiaLazy::class, $page->inertiaTitle);
        $this->assertInstanceOf(InertiaDeferred::class, $page->deferredTitle);
        $this->assertInstanceOf(OptionalProp::class, $page->optionalTitle);
        $this->assertInstanceOf(DeferProp::class, $page->deferValueTitle);
        $this->assertInstanceOf(OnceProp::class, $page->onceTitle);
        $this->assertInstanceOf(MergeProp::class, $page->deepMergeTitle);
        $this->assertTrue($page->deepMergeTitle->shouldDeepMerge());
        $this->assertInstanceOf(MergeProp::class, $page->mergeTitle);
        $this->assertFalse($page->mergeTitle->shouldDeepMerge());
        $this->assertInstanceOf(AlwaysProp::class, $page->alwaysTitle);
    }

    public function test_a_deferred_merge_and_an_unsubscribed_live_prop_are_both_lazy(): void
    {
        $page = NotePage::from([]);

        $this->assertSame(1, $this->resolverCount());
        $this->assertInstanceOf(DeferProp::class, $page->deferredMergeTitle);
        $this->assertTrue($page->deferredMergeTitle->shouldDeepMerge());
        $this->assertInstanceOf(LiveProp::class, $page->liveTitle);

        $this->assertSame('Groceries', ($page->deferredMergeTitle)());
        $this->assertSame(2, $this->resolverCount());
        $this->assertSame('Groceries', ($page->liveTitle)());
        $this->assertSame(3, $this->resolverCount());
    }

    public function test_a_lazy_value_makes_its_resolver_only_when_it_is_sent(): void
    {
        $page = NotePage::from([]);
        $this->assertInstanceOf(ClosureLazy::class, $page->closureTitle);
        $this->assertInstanceOf(InertiaLazy::class, $page->inertiaTitle);
        $this->assertInstanceOf(InertiaDeferred::class, $page->deferredTitle);

        $props = [
            $page->closureTitle->resolve(),
            $page->inertiaTitle->resolve(),
            $page->deferredTitle->resolve(),
            $page->optionalTitle,
            $page->deferValueTitle,
            $page->onceTitle,
            $page->mergeTitle,
            $page->deepMergeTitle,
            $page->alwaysTitle,
        ];

        foreach ($props as $sent => $value) {
            $this->assertSame($sent + 1, $this->resolverCount());
            $this->assertIsCallable($value);
            $this->assertSame('Groceries', $value());
        }

        $this->assertSame(10, $this->resolverCount());
    }

    public function test_a_scrolled_list_takes_its_items_and_pages_from_its_resolver(): void
    {
        $page = NotePage::from([]);

        $this->assertInstanceOf(ScrollProp::class, $page->lines);
        $this->assertSame(['lines' => ['Milk', 'Bread'], 'next' => 'Bread'], ($page->lines)());
        $this->assertSame(
            ['pageName' => NoteLinesResolver::PAGE_NAME, 'previousPage' => null, 'nextPage' => 'Bread', 'currentPage' => 1],
            $page->lines->metadata(),
        );
    }

    private function resolverCount(): int
    {
        return $this->app->make(ResolverCalls::class)->count;
    }
}
