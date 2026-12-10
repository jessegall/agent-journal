<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use Domain\Chat\Data\AgentChoiceScopeData;
use Domain\Chat\Data\AgentOptionData;
use Domain\Chat\Data\AgentPageCursorData;
use Domain\Chat\Http\Pages\Chat\Resolvers\AgentChoicesDataResolver;
use Domain\Chat\Tests\TestCase;
use Spatie\LaravelData\Optional;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * The chat list's next page holds the agents after the one its cursor names, those never active by id downward, and
 * names no page after the last.
 */
#[TestsMachinery(AgentChoicesDataResolver::class)]
final class AgentChoicesDataResolverTest extends TestCase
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

        $page = AgentChoicesDataResolver::forScope(...[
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
