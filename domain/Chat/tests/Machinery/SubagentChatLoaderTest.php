<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use Domain\Chat\Data\AgentInput;
use Domain\Chat\Data\ChatItemsPageData;
use Domain\Chat\Exceptions\SubagentViewRefused;
use Domain\Chat\Http\Loaders\SubagentChatLoader;
use Domain\Chat\Tests\TestCase;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsMachinery;

/**
 * The conversation a subagent shares with its parent, its brief first, read for the owner who is not in it; an agent
 * no other agent dispatched is refused.
 */
#[TestsMachinery(SubagentChatLoader::class)]
final class SubagentChatLoaderTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * None by name: a dispatch commits under repeatable read, and what the test wrote is emptied when it ends.
     */
    protected const array TABLES = [];

    public function test_the_owner_reads_the_conversation_a_subagent_shares_with_its_parent(): void
    {
        $brief = 'Count to five.';
        $this->journal->owner()->installProfiles()->installInboxes()->agent('Lead')
            ->subagent('Lead', 'Reader', $brief);
        $this->journal->actAs('Owner');

        $page = $this->read('Reader');

        $this->assertSame([$brief], array_column(array_column($page->toArray()['entries'], 'message'), 'body'));
    }

    public function test_an_agent_no_other_agent_dispatched_is_refused(): void
    {
        $this->journal->owner()->agent('Lead');
        $this->journal->actAs('Owner');
        $leadId = $this->journal->agentCalled('Lead')->id;

        $this->expectExceptionObject(SubagentViewRefused::notSubagent($leadId));

        $this->read('Lead');
    }

    private function read(string $agent): ChatItemsPageData
    {
        $agentId = $this->journal->agentCalled($agent)->id;

        return $this->app->make(SubagentChatLoader::class)(AgentInput::validateAndCreate(['agentId' => $agentId]));
    }

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...parent::bootedDomains());
    }
}
