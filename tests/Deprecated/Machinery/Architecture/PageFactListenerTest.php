<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use App\Deprecated\Bus\ListenerOwnership;
use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Listeners\BroadcastPageChange;
use App\Deprecated\Http\Navigation\Contracts\AgentActivityUpdate;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use App\Deprecated\Http\Navigation\Contracts\LiveValueChanged;
use App\Deprecated\Support\Bootstrap\CoreListenerFolderList;
use App\Engine\Reflection\CachedReflectorFactory;
use App\Engine\Reflection\Reflector;
use Illuminate\Contracts\Events\Dispatcher;
use Tests\Architecture\TestCase;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * The listener that notifies the open pages is typed on the group of facts that change a page, so every event of Core
 * and of the domains that joins the group reaches it; and each of them declares what it changes, its lists, its live
 * value or the agents' activity, since nothing broad is sent. A fact with no browser effect stays out of the group.
 */
#[TimeLimit(seconds: 15, reason: 'It reads every event folder of the project.')]
final class PageFactListenerTest extends TestCase
{
    private const string HOW_TO_DECLARE
        = 'Implement ListSubjectFact, LiveValueChanged or AgentActivityUpdate; leave ClientUpdate if no page shows it.';

    public function test_every_event_that_updates_a_page_is_received_by_the_page_listener(): void
    {
        $listeners = $this->app->make(Dispatcher::class)->getRawListeners();
        $events = $this->pageEvents();
        $unheard = array_values(array_filter(
            $events,
            fn (string $event) => ! self::names($listeners[$event] ?? [], BroadcastPageChange::class),
        ));

        $this->assertNotSame([], $events);
        $this->assertNoResults($unheard);
    }

    public function test_every_event_that_updates_a_page_declares_what_it_changes(): void
    {
        $events = $this->pageEvents();
        $undeclared = array_values(array_filter($events, fn (string $event) => ! self::declaresProjection($event)));

        $this->assertNotSame([], $events);
        $this->assertNoResults($undeclared, self::HOW_TO_DECLARE);
    }

    /**
     * @return list<class-string>
     */
    private function pageEvents(): array
    {
        $ownership = new ListenerOwnership(
            $this->app->make(DomainRegistry::class),
            CoreListenerFolderList::all(),
            new CachedReflectorFactory(),
            app_path(),
        );

        return $ownership->eventsOf(ClientUpdate::class);
    }

    /**
     * Whether the fact names the events of exactly what it changes.
     */
    private static function declaresProjection(string $event): bool
    {
        return Reflector::extendsType($event, ListSubjectFact::class)
            || Reflector::extendsType($event, LiveValueChanged::class)
            || Reflector::extendsType($event, AgentActivityUpdate::class);
    }

    /**
     * Whether the wired listeners, in whatever wrapper the dispatcher keeps them, name the listener class.
     */
    private static function names(mixed $listeners, string $class): bool
    {
        return str_contains(stripslashes((string) json_encode($listeners)), $class.'@');
    }
}
