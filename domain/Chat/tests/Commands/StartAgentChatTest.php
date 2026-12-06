<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Agents\Dtos\AgentStartConfiguration;
use App\Actors\ActorReference;
use App\Agents\Data\AgentProjectChoiceData;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Drivers\DriverKey;
use App\Inboxes\Models\Inbox;
use App\Profiles\Data\ProfileBase;
use App\Profiles\ProfileKey;
use App\Projects\Enums\WorkspaceMode;
use App\Resolvers\Agents\AgentProjectResolver;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Eloquent\JournalBuilder;
use Domain\Chat\Commands\StartAgentChat\StartAgentChatCommand;
use Domain\Chat\Dtos\StartAgentChatInput;
use Domain\Chat\Enums\NumberedName;
use Domain\Chat\Resolvers\NumberGroupResolver;
use Domain\Chat\Tests\TestCase;
use Illuminate\Support\Str;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;

/**
 * The owner starts an agent and its chat in one action: the chat holds the owner and the new agent, a replay returns
 * the same chat with one agent, and a refused start leaves neither an agent nor a chat.
 */
#[TestsCommand(StartAgentChatCommand::class)]
final class StartAgentChatTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['agent_stacks', 'shell_receipts', 'agent_stops'];

    public function test_the_chat_holds_the_owner_and_the_new_agent_and_a_replay_starts_nothing_more(): void
    {
        $account = $this->journal->owner()->installProfiles()->createAccount('Work');
        $start = $this->start($account->id, ProfileBase::agent()->key);
        $key = strtolower((string) Str::ulid());
        $agentNumber = $this->nextNumber(NumberedName::Agent);
        $chatNumber = $this->nextNumber(NumberedName::Chat);

        $inboxId = $this->journal->asOwnerReading(fn () => $this->journal->run($start, $key)->get());
        $again = $this->journal->asOwnerReading(fn () => $this->journal->run($start, $key)->get());

        $agent = Agent::query()->where('name_number', $agentNumber)->sole();
        $this->assertSame($inboxId, $again);
        $this->assertSame('Writer', InboxResolver::one($inboxId)->resolve()->label);
        $next = $this->journal->asOwnerReading(fn () => $this->journal->run($this->start($account->id, ProfileBase::agent()->key, null))->get());
        $this->assertSame(NumberedName::Chat->withNumber($chatNumber + 1), InboxResolver::one($next)->resolve()->label);
        $second = Agent::query()->where('name_number', $agentNumber + 1)->sole();
        $this->assertSame(NumberedName::Agent->withNumber($agentNumber + 1), $second->name);
        $this->assertTrue(InboxMemberResolver::isAttached($inboxId, ActorReference::forAgent($agent->id))->resolve());
        $this->assertTrue(InboxMemberResolver::isAttached($inboxId, $this->journal->actorCalled('Owner'))->resolve());
    }

    public function test_the_new_agent_starts_in_the_main_project_and_keeps_its_other_workspace(): void
    {
        $account = $this->journal->owner()->installProfiles()->createAccount('Work');
        $this->journal->exportFolders(['manual' => '/srv/manual', 'library' => '/srv/library']);
        $main = $this->journal->readyFolder('manual', 'Manual');
        $other = $this->journal->readyFolder('library', 'Library');
        $profile = ProfileBase::agent();

        $projects = [
            new AgentProjectChoiceData($other->project_id, WorkspaceMode::Worktree),
            new AgentProjectChoiceData($main->project_id, WorkspaceMode::Direct),
        ];
        $start = new StartAgentChatInput(new AgentStartConfiguration(DriverKey::fromString('claude'), $account->id, 'haiku', 'low', $profile->key), $projects, $main->project_id, 'Writer');
        $command = new StartAgentChatCommand($start);
        $agentNumber = $this->nextNumber(NumberedName::Agent);

        $this->journal->asOwner($command);

        $agent = Agent::query()->where('name_number', $agentNumber)->sole();
        $records = array_values(AgentProjectResolver::forAgent($agent->id)->many()->resolve()->all());
        $this->assertSame([$main->project_id, $other->project_id], array_column($records, 'project_id'));
        $this->assertSame([WorkspaceMode::Direct, WorkspaceMode::Worktree], array_column($records, 'mode'));
    }

    public function test_a_refused_start_opens_no_chat(): void
    {
        $account = $this->journal->owner()->installProfiles()->createAccount('Work');
        $inboxes = Inbox::query()->count();
        $agentNumber = $this->nextNumber(NumberedName::Agent);

        $this->assertThrows(
            fn () => $this->journal->asOwner($this->start($account->id, ProfileBase::readOnlySubagent()->key)),
            StartRefused::class,
        );

        $this->assertSame($inboxes, Inbox::query()->count());
        $this->assertSame($agentNumber, $this->nextNumber(NumberedName::Agent));
    }

    private function nextNumber(NumberedName $series): int
    {
        $group = NumberGroupResolver::oneInScope(
            static fn (JournalBuilder $query) => $query->named($series->value),
        )->resolve();

        return $group->last_number + 1;
    }

    private function start(string $accountId, ProfileKey $profileKey, string|null $title = 'Writer'): StartAgentChatCommand
    {
        return new StartAgentChatCommand(new StartAgentChatInput(new AgentStartConfiguration(DriverKey::fromString('claude'), $accountId, 'haiku', 'low', $profileKey), title: $title));
    }
}
