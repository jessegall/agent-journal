<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use Domain\Chat\Data\AgentOptionData;
use Domain\Chat\Data\FoldedChatsInput;
use Domain\Chat\Http\Loaders\FoldedChatsLoader;
use Domain\Chat\Tests\TestCase;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;

/**
 * The folded chats show the named agents that still run a session; an agent with no session stays out.
 */
#[TestsMachinery(FoldedChatsLoader::class)]
final class FoldedChatsLoaderTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_only_the_named_agents_with_a_session_are_shown(): void
    {
        $this->journal->owner()->agent('Planner')->idleAgent('Reviewer');
        $planner = $this->journal->agentCalled('Planner')->id;
        $reviewer = $this->journal->agentCalled('Reviewer')->id;
        $this->journal->actAs('Owner');

        $page = $this->app->make(FoldedChatsLoader::class)(FoldedChatsInput::validateAndCreate([
            'agentIds' => [$planner, $reviewer],
        ]));

        $this->assertSame([$planner], array_map(fn (AgentOptionData $agent) => $agent->id, $page->agents));
    }
}
