<?php

declare(strict_types=1);

namespace Tests\Engine\Bus;

use App\Engine\Bus\EventSourceRegistry;
use Domain\Automation\Tests\Support\DeskCalled;
use Domain\Automation\Tests\Support\DesksDomain;
use Override;
use Tests\Engine\Bus\Fixtures\UnreadEvent;
use Tests\Fixtures\DockCards\BookmarksDomain;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(EventSourceRegistry::class)]
final class EventSourceRegistryTest extends EngineTestCase
{
    public function test_an_event_is_read_from_the_domain_that_gives_its_facts(): void
    {
        $actor = $this->actor();
        $called = new DeskCalled('1', $actor->actorId(), 'Hello');
        $sources = $this->app->make(EventSourceRegistry::class);

        $this->assertTrue($sources->carriesWords($called));
        $this->assertSame('Hello', $sources->routesOf($called)[0]->text);
        $this->assertCount(1, $sources->routesFor($called, $actor));
        $this->assertSame([], $sources->routesFor($called, $this->newActor()));
        $this->assertTrue($sources->chainOf($called)->isEmpty());
    }

    public function test_an_event_no_domain_gives_the_facts_of_has_none(): void
    {
        $sources = $this->app->make(EventSourceRegistry::class);
        $unknown = new UnreadEvent();

        $this->assertFalse($sources->carriesWords($unknown));
        $this->assertSame([], $sources->routesOf($unknown));
        $this->assertSame([], $sources->routesFor($unknown, $this->actor()));
        $this->assertTrue($sources->chainOf($unknown)->isEmpty());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [BookmarksDomain::class, DesksDomain::class];
    }
}
