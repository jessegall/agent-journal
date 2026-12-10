<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Deprecated\Actors\ActorReference;
use App\Agents\Data\AgentProjectChoiceData;
use App\Agents\Models\Agent;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Projects\Enums\WorkspaceMode;
use App\Deprecated\Records\Models\NumberGroup;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Chat\Commands\StartAgentChat\StartAgentChatCommand;
use Domain\Chat\Dtos\StartAgentChatInput;
use Domain\Chat\Enums\NumberedName;
use Domain\Chat\Tests\TestCase;
use Illuminate\Support\Str;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Fixtures\Profiles\TestProposal;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * The owner starts an agent and its chat in one action: the chat holds the owner and the new agent, a replay returns
 * the same chat with one agent, named for its number when the start names none.
 */
#[TestsCommand(StartAgentChatCommand::class)]
final class StartAgentChatTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['agent_stacks', 'shell_receipts', 'agent_stops'];

    public function test_the_chat_holds_the_owner_and_the_new_agent_and_a_replay_starts_nothing_more(): void
    {
        $account = $this->journal->owner()->installProfiles()->createAccount('Work');
        $this->journal->activatedProfile(TestProposal::of(TestProposal::profile('writer')));
        $start = $this->start($account->id, StartProfileKey::fromString('writer'));
        $key = strtolower((string) Str::ulid());
        $chatNumber = $this->nextNumber(NumberedName::Chat);

        $inboxId = $this->journal->asOwnerReading(fn () => $this->journal->run($start, $key)->get()->id);
        $again = $this->journal->asOwnerReading(fn () => $this->journal->run($start, $key)->get()->id);

        $agent = Agent::query()->sole();
        $this->assertSame($inboxId, $again);
        $this->assertSame('Writer', InboxResolver::one($inboxId)->resolve()->label);
        $next = $this->journal->asOwnerReading(fn () => $this->journal->run($this->start($account->id, null, null))->get()->id);
        $this->assertSame(NumberedName::Chat->withNumber($chatNumber + 1), InboxResolver::one($next)->resolve()->label);
        $second = Agent::query()->orderByDesc('number')->firstOrFail();
        $this->assertSame($agent->number + 1, $second->number);
        $this->assertSame("Agent {$second->number}", $second->name);
        $this->assertTrue(InboxResolver::one($inboxId)->resolve()->hasActiveMember(ActorReference::forAgent($agent->id)));
        $this->assertTrue(InboxResolver::one($inboxId)->resolve()->hasActiveMember($this->journal->actorCalled('Owner')));
    }

    public function test_the_new_agent_starts_in_the_main_project_and_keeps_its_other_workspace(): void
    {
        $account = $this->journal->owner()->installProfiles()->createAccount('Work');
        $this->journal->exportFolders(['manual' => '/srv/manual', 'library' => '/srv/library']);
        $main = $this->journal->readyFolder('manual', 'Manual');
        $other = $this->journal->readyFolder('library', 'Library');

        $projects = [
            new AgentProjectChoiceData($other->project_id, WorkspaceMode::Worktree),
            new AgentProjectChoiceData($main->project_id, WorkspaceMode::Direct),
        ];
        $start = new StartAgentChatInput(DriverKey::fromString('claude'), $account->id, 'haiku', 'low', null, $projects, $main->project_id, 'Writer');
        $command = new StartAgentChatCommand($start);

        $this->journal->asOwner($command);

        $agent = Agent::query()->sole();
        $records = array_values(AgentResolver::one($agent->id)->resolve()->projectRecords->all());
        $this->assertSame([$main->project_id, $other->project_id], array_column($records, 'project_id'));
        $this->assertSame([WorkspaceMode::Direct, WorkspaceMode::Worktree], array_column($records, 'mode'));
    }

    private function nextNumber(NumberedName $series): int
    {
        $group = NumberGroup::query()->named($series->value)->first();

        return ($group?->last_number ?? 0) + 1;
    }

    private function start(string $accountId, StartProfileKey|null $profileKey, string|null $title = 'Writer'): StartAgentChatCommand
    {
        return new StartAgentChatCommand(new StartAgentChatInput(DriverKey::fromString('claude'), $accountId, 'haiku', 'low', $profileKey, title: $title));
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
