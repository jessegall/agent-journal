<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Actors\ActorReference;
use App\Agents\Commands\RecordActivity\RecordActivityCommand;
use App\Agents\Enums\ActivityType;
use App\Agents\Models\ActivityEntry;
use App\Messages\Models\Message;
use App\Resolvers\Agents\AgentResolver;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * What an actor did is written as an entry of its activity: an agent's under the agent's project, a user's under none.
 */
#[TestsCommand(RecordActivityCommand::class)]
final class RecordActivityTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_agents_entry_belongs_to_its_project(): void
    {
        $this->journal->owner()->agent('Writer');
        $writer = $this->journal->agentCalled('Writer');

        $this->journal->asSystem(new RecordActivityCommand(ActorReference::of($writer), ActivityType::Posted, 'Chat'));

        $entry = AgentResolver::one($writer->id)->resolve()->activityEntries->sole();
        $this->assertSame(
            [ActivityType::Posted, 'Chat', $writer->id],
            [$entry->type, $entry->subject, $entry->actor_id],
        );
        $this->assertSame(AgentResolver::one($writer->id)->resolve()->projectOwner()->projectId(), $entry->project_id);
    }

    public function test_a_narration_is_the_agents_activity_and_no_message(): void
    {
        $this->journal->owner()->agent('Writer');
        $writer = $this->journal->agentCalled('Writer');

        $this->journal->asSystem(
            new RecordActivityCommand(ActorReference::of($writer), ActivityType::Narrated, 'Reading the brief.'),
        );

        $entry = ActivityEntry::query()->sole();
        $this->assertSame([ActivityType::Narrated, $writer->id], [$entry->type, $entry->actor_id]);
        $this->assertSame(0, Message::query()->count());
    }

    public function test_a_users_entry_belongs_to_no_project(): void
    {
        $this->journal->owner();
        $owner = ActorReference::of($this->journal->ownerUser());

        $this->journal->asSystem(new RecordActivityCommand($owner, ActivityType::Narrated, 'Reading'));

        $user = $this->journal->ownerUser()->load('activityEntries');

        $this->assertNull($user->activityEntries->sole()->project_id);
    }
}
