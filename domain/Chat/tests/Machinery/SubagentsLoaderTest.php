<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Sessions\Enums\SessionActivityStatus;
use Domain\Chat\Data\AgentInput;
use Domain\Chat\Data\SubagentData;
use Domain\Chat\Data\SubagentsData;
use Domain\Chat\Http\Loaders\SubagentsLoader;
use Domain\Chat\Tests\TestCase;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsMachinery;

/**
 * The agents one agent dispatched, oldest first, each with its status and how many it dispatched in turn; an agent
 * with none lists none.
 */
#[TestsMachinery(SubagentsLoader::class)]
final class SubagentsLoaderTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * None by name: a dispatch commits under repeatable read, and what the test wrote is emptied when it ends.
     */
    protected const array TABLES = [];

    public function test_the_children_are_listed_oldest_first_with_their_status_and_their_children(): void
    {
        $this->journal->owner()->installProfiles()->installInboxes()->agent('Lead')
            ->subagent('Lead', 'Reader')
            ->subagent('Lead', 'Checker')
            ->subagent('Reader', 'Scout');
        $this->journal->actAs('Owner');

        $children = $this->read('Lead')->children;

        $this->assertSame(['Reader', 'Checker'], array_map(fn (SubagentData $child) => $child->name, $children));
        $this->assertSame([1, 0], array_map(fn (SubagentData $child) => $child->childCount, $children));
        $this->assertInstanceOf(SessionActivityStatus::class, $children[0]->status->sessionStatus);
    }

    public function test_an_agent_that_dispatched_none_lists_none(): void
    {
        $this->journal->owner()->agent('Lead');
        $this->journal->actAs('Owner');

        $this->assertSame([], $this->read('Lead')->children);
    }

    private function read(string $agent): SubagentsData
    {
        $agentId = $this->journal->agentCalled($agent)->id;

        return $this->app->make(SubagentsLoader::class)(AgentInput::validateAndCreate(['agentId' => $agentId]));
    }

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...parent::bootedDomains());
    }
}
