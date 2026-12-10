<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Web;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Enums\PageData;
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
use Tests\Fixtures\ResolverProps\ResolverCallCounter;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The DataResolver attribute wraps a property's value in the prop type its type names, and makes the resolver only when
 * that prop is sent; a property with no prop type gets the value at once.
 */
#[TestsMachinery(DataResolver::class)]
final class DataResolverTest extends TestCase
{
    use RefreshHookDatabase;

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
        $this->assertInstanceOf(MergeProp::class, $page->mergeTitle);
        $this->assertInstanceOf(AlwaysProp::class, $page->alwaysTitle);
    }

    public function test_a_deferred_value_and_an_unsubscribed_live_value_are_both_lazy(): void
    {
        $page = NotePage::from([]);

        $this->assertSame(1, $this->resolverCount());
        $this->assertInstanceOf(DeferProp::class, $page->deferredMergeTitle);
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
            $page->alwaysTitle,
        ];

        foreach ($props as $sent => $value) {
            $this->assertSame($sent + 1, $this->resolverCount());
            $this->assertIsCallable($value);
            $this->assertSame('Groceries', $value());
        }

        $this->assertSame(9, $this->resolverCount());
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

    public function test_an_unselected_live_or_scrolled_value_makes_no_resolver(): void
    {
        $page = NotePage::from([]);

        $this->assertInstanceOf(LiveProp::class, $page->followedTitle);
        $this->assertFalse($page->followedTitle->isLive());
        $this->assertInstanceOf(ScrollProp::class, $page->lines);
        $this->assertSame(1, $this->resolverCount());

        ($page->lines)();

        $this->assertSame(2, $this->resolverCount());
    }

    public function test_a_selected_live_value_finds_the_viewers_listeners_only_then(): void
    {
        $owner = $this->journal->owner()->ownerUser();
        $this->actingAs($owner);
        $page = NotePage::from([]);

        $this->assertInstanceOf(LiveProp::class, $page->followedTitle);
        $selected = ($page->followedTitle)();

        $this->assertInstanceOf(LiveProp::class, $selected);
        $this->assertTrue($selected->isLive());
        $this->assertSame([PageData::Services->eventName()], $selected->liveListeners()[0]['events']);
        $this->assertSame('Groceries', $selected());
        $this->assertSame(2, $this->resolverCount());
    }

    public function test_a_guest_gets_the_plain_value_of_a_live_value(): void
    {
        $page = NotePage::from([]);

        $this->assertInstanceOf(LiveProp::class, $page->followedTitle);
        $this->assertSame('Groceries', ($page->followedTitle)());
    }

    public function test_a_followed_deferred_value_keeps_its_group_rescue_and_listeners(): void
    {
        $this->actingAs($this->journal->owner()->ownerUser());
        $page = NotePage::from([]);

        $this->assertInstanceOf(DeferProp::class, $page->followedDeferredTitle);
        $this->assertSame('notes', $page->followedDeferredTitle->group());
        $this->assertTrue($page->followedDeferredTitle->shouldRescue());
        $this->assertTrue($page->followedDeferredTitle->isLive());
        $this->assertSame(1, $this->resolverCount());
    }

    public function test_a_guests_deferred_value_keeps_its_rescue_with_no_channel(): void
    {
        $page = NotePage::from([]);

        $this->assertInstanceOf(DeferProp::class, $page->followedDeferredTitle);
        $this->assertTrue($page->followedDeferredTitle->shouldRescue());
        $this->assertFalse($page->followedDeferredTitle->isLive());
    }

    private function resolverCount(): int
    {
        return $this->app->make(ResolverCallCounter::class)->count;
    }
}
