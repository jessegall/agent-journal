<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Deprecated\Http\Sharing\OccurrenceSelection;
use Domain\Chat\Data\SubagentData;
use Domain\Chat\Data\SubagentsData;
use Domain\Chat\Http\ChatPanelReader;
use Domain\Chat\Tests\TestCase;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\OptionalProp;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;

/**
 * Each opened branch, folded chat and subagent conversation is its own key, read only for the records the visit names;
 * a visit naming more than the most occurrences declares none.
 */
#[TestsMachinery(ChatPanelReader::class)]
final class ChatPanelReaderTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * None by name: a dispatch commits under repeatable read, and what the test wrote is emptied when it ends.
     */
    protected const array TABLES = [];

    public function test_two_open_branches_each_list_their_children(): void
    {
        $this->journal->owner()->installProfiles()->installInboxes()->agent('Lead')
            ->subagent('Lead', 'Reader')
            ->subagent('Reader', 'Scout');
        $this->journal->actAs('Owner');
        $lead = $this->journal->agentCalled('Lead')->id;
        $reader = $this->journal->agentCalled('Reader')->id;

        $props = $this->propsFor(['agentBranches' => [$lead, $reader]]);

        $this->assertSame(['Reader'], self::namesOf($this->valueOf($props, 'agentBranch_'.$lead)));
        $this->assertSame(['Scout'], self::namesOf($this->valueOf($props, 'agentBranch_'.$reader)));
    }

    public function test_a_folded_agent_without_a_running_chat_comes_back_as_none(): void
    {
        $this->journal->owner()->agent('Planner')->idleAgent('Reviewer');
        $this->journal->actAs('Owner');
        $planner = $this->journal->agentCalled('Planner')->id;
        $reviewer = $this->journal->agentCalled('Reviewer')->id;

        $props = $this->propsFor(['foldedChats' => [$planner, $reviewer]]);

        $this->assertSame($planner, $this->valueOf($props, 'foldedChat_'.$planner)->id);
        $this->assertNull($this->valueOf($props, 'foldedChat_'.$reviewer));
    }

    public function test_a_visit_naming_too_many_or_forged_records_declares_no_key(): void
    {
        $this->journal->owner()->agent('Lead');
        $this->journal->actAs('Owner');
        $lead = $this->journal->agentCalled('Lead')->id;
        $others = array_map(fn (): string => (string) Str::ulid(), range(1, OccurrenceSelection::MOST_OCCURRENCES));

        $this->assertSame([], $this->propsFor(['agentBranches' => [$lead, ...$others]]));
        $this->assertSame([], $this->propsFor(['agentBranches' => ['agentBranch_'.$lead]]));
        $this->assertArrayHasKey('agentBranch_'.$lead, $this->propsFor(['agentBranches' => [$lead]]));
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function propsFor(array $query): array
    {
        $this->app->instance(Request::class, Request::create('/', 'GET', $query));
        $this->app->forgetInstance(OccurrenceSelection::class);

        return $this->app->make(ChatPanelReader::class)->props();
    }

    /**
     * @param  array<string, mixed>  $props
     */
    private function valueOf(array $props, string $key): mixed
    {
        $optional = $props[$key];
        $this->assertInstanceOf(OptionalProp::class, $optional);

        return $optional();
    }

    /**
     * @return list<string>
     */
    private static function namesOf(SubagentsData $branch): array
    {
        return array_map(fn (SubagentData $child): string => $child->name, $branch->children);
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
