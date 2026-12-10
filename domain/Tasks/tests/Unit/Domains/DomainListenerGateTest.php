<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Unit\Domains;

use App\Bus\AvailableListener;
use App\Bus\ListenerRegistry;
use App\Domains\Contracts\DomainAvailability;
use App\Providers\DomainEventServiceProvider;
use App\States\Engine\Enums\ListenerLane;
use Domain\Tasks\Listeners\BindTaskVerificationResult;
use Domain\Tasks\TasksDomain;
use stdClass;
use Tests\Fixtures\Listeners\CountingListener;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Settings\SwitchesDomainsOff;
use Tests\Deprecated\TestCase;

/**
 * A domain's listeners run only while the domain that owns them is available, asked when the event is delivered;
 * Core's listeners and registration closures always run, and the cached map gets the same gate as the discovered one.
 */
final class DomainListenerGateTest extends TestCase
{
    use SwitchesDomainsOff;

    /**
     * The domains this test uses beside core.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    public function test_a_gated_listener_runs_only_while_its_domain_is_available_requested_at_delivery(): void
    {
        CountingListener::$received = 0;

        $available = new class implements DomainAvailability
        {
            public bool $plansOn = false;

            public function isEnabled(string $owner): bool
            {
                return $owner !== 'Plans' || $this->plansOn;
            }
        };

        $this->app->instance(DomainAvailability::class, $available);
        $gate = new AvailableListener('Plans', CountingListener::class);

        $gate(new stdClass());
        $this->assertSame(0, CountingListener::$received);

        $available->plansOn = true;
        $gate(new stdClass());
        $this->assertSame(1, CountingListener::$received);
    }

    public function test_domain_listeners_are_gated_by_their_domain_and_the_map_keeps_every_declaration(): void
    {
        $provider = new DomainEventServiceProvider($this->app);
        $discovered = $provider->discoverEvents();
        unset($discovered[DomainEventServiceProvider::LANES], $discovered[DomainEventServiceProvider::STATE_EVENTS]);
        $gated = $provider->getEvents();
        $registry = $this->app->make(ListenerRegistry::class);
        $kept = [];

        foreach (array_keys($discovered) as $event) {
            $inTransaction = $registry->listenersOf($event, ListenerLane::InCommandTransaction);
            $durable = $registry->listenersOf($event, ListenerLane::Durable);
            $kept[$event] = count($gated[$event] ?? []) + count($inTransaction) + count($durable);
        }

        $this->assertSame(array_map('count', $discovered), $kept);

        $owners = [];
        $coreListeners = [];

        foreach ($gated as $listeners) {
            foreach ($listeners as $listener) {
                if ($listener instanceof AvailableListener) {
                    $owners[explode('@', $listener->listener)[0]] = $listener->owner;
                } elseif (is_string($listener)) {
                    $coreListeners[] = explode('@', $listener)[0];
                }
            }
        }

        $this->assertSame('Tasks', $owners[BindTaskVerificationResult::class]);
        $this->assertNotEmpty(array_filter($coreListeners, fn (string $class) => str_starts_with($class, 'App\\')));
        $this->assertSame([], array_filter($coreListeners, fn (string $class) => str_starts_with($class, 'Domain\\')));
    }
}
