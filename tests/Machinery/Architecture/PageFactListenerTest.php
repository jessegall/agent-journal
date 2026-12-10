<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Bus\ListenerOwnership;
use App\Domains\DomainRegistry;
use App\Http\Listeners\BroadcastPageChange;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Support\Bootstrap\CoreListenerFolderList;
use App\Support\Reflection\CatalogueReflectorFactory;
use Illuminate\Contracts\Events\Dispatcher;
use Tests\Architecture\TestCase;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The listener that notifies the open pages is typed on the group of facts that change a page, so every event of Core
 * and of the domains that joins the group reaches it, exported or not, with no list of events to keep.
 */
#[TimeLimit(seconds: 15, reason: 'It reads every event folder of the project.')]
final class PageFactListenerTest extends TestCase
{
    public function test_every_event_that_updates_a_page_is_received_by_the_page_listener(): void
    {
        $listeners = $this->app->make(Dispatcher::class)->getRawListeners();
        $registry = $this->app->make(DomainRegistry::class);
        $ownership = new ListenerOwnership(
            $registry,
            CoreListenerFolderList::all(),
            new CatalogueReflectorFactory(),
            app_path(),
        );
        $events = $ownership->eventsOf(ClientUpdate::class);
        $unheard = array_values(array_filter(
            $events,
            fn (string $event) => ! self::names($listeners[$event] ?? [], BroadcastPageChange::class),
        ));

        $this->assertNotSame([], $events);
        $this->assertNoResults($unheard);
    }

    /**
     * Whether the wired listeners, in whatever wrapper the dispatcher keeps them, name the listener class.
     */
    private static function names(mixed $listeners, string $class): bool
    {
        return str_contains(stripslashes((string) json_encode($listeners)), $class.'@');
    }
}
