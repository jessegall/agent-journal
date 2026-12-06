<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use Domain\Chat\Data\AgentChoiceScopeData;
use Domain\Chat\Data\AgentOptionData;
use Domain\Chat\Data\AgentPageCursorData;
use Domain\Chat\Http\Pages\Chat\Resolvers\AgentChoicesResolver;
use Domain\Chat\Tests\TestCase;
use Spatie\LaravelData\Optional;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;

/**
 * The chat list's next page holds the agents after the one its cursor names, those never active by id downward, and
 * names no page after the last.
 */
#[TestsMachinery(AgentChoicesResolver::class)]
final class AgentChoicesResolverTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_page_after_an_agent_never_active_holds_the_ones_below_it(): void
    {
        $this->journal->owner()->idleAgent('Planner')->idleAgent('Reviewer');

        $ids = [
            $this->journal->agentCalled('Planner')->id,
            $this->journal->agentCalled('Reviewer')->id,
        ];

        rsort($ids);
        $this->journal->actAs('Owner');

        $page = $this->app->makeWith(AgentChoicesResolver::class, [
            'after' => AgentPageCursorData::from(['afterAgentId' => $ids[0]]),
            'scope' => AgentChoiceScopeData::from([
                'viewer' => $this->journal->actorCalled('Owner')->text(),
                'search' => '',
                'filter' => 'all',
                'showsRetired' => false,
            ]),
            'token' => null,
            'requestId' => 1,
        ])->resolve();

        $listed = array_map(fn (AgentOptionData $agent) => $agent->id, $page->agents);

        $this->assertSame(
            [true, false, true],
            [in_array($ids[1], $listed, true), in_array($ids[0], $listed, true), $page->next instanceof Optional],
        );
    }
}
