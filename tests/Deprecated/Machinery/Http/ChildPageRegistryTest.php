<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Http;

use App\Deprecated\Http\ChildPages\ChildPageRegistry;
use App\Deprecated\Http\Layouts\Agents\AgentShowPageLayout;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Tests\Fixtures\ChildPages\RequestPathActionSource;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

/**
 * The registry lives across requests, so it makes each action source from the container of the request in hand, as a
 * long-running server hands every request a container of its own.
 */
#[TestsMachinery(ChildPageRegistry::class)]
final class ChildPageRegistryTest extends TestCase
{
    public function test_an_action_source_is_made_for_the_request_in_hand_not_the_one_the_registry_was_made_in(): void
    {
        $registry = $this->app->make(ChildPageRegistry::class);
        $registry->addActions(AgentShowPageLayout::class, RequestPathActionSource::class);
        $booted = Container::getInstance();
        $later = clone $booted;
        $later->instance('request', Request::create('/agents/later'));
        Container::setInstance($later);

        try {
            $actions = $registry->actionsOf(AgentShowPageLayout::class, 'agent-1');
        } finally {
            Container::setInstance($booted);
        }

        $this->assertSame('agents/later', $actions->toArray()['primary']['label']);
    }
}
