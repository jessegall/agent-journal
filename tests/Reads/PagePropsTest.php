<?php

declare(strict_types=1);

namespace Tests\Reads;

use App\Web\LiveProps;
use App\Web\PageProps;
use Closure;
use Spatie\LaravelData\Lazy;
use Tests\Support\Entries\Attributes\TestsRead;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A guest's props listen to nothing.
 */
#[TestsRead(PageProps::class)]
final class PagePropsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_guests_props_listen_to_nothing(): void
    {
        $this->journal->asGuest();
        $live = $this->app->make(LiveProps::class);

        $this->assertFalse($live->mark(Lazy::inertia(fn () => 'read')->resolve())->isLive());
        $this->assertFalse($live->mark(Lazy::inertiaDeferred(fn () => 'read', 'sections')->resolve())->isLive());
        $this->assertInstanceOf(Closure::class, $live->value(fn () => 'read'));
    }
}
