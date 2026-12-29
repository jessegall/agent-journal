<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex\AppServerDriver;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Events\AgentInheritedSizeChanged;
use Domain\Core\Agents\Events\AgentUpdated;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Support\ContextSizeReader;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ContextSizeReader::class)]
final class ContextSizeReaderTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * @var array<string, string>
     */
    private array $accounts = [];

    public function test_a_child_takes_the_size_of_its_parent_and_keeps_none_of_its_own(): void
    {
        $parent = $this->claudeAgent();
        $child = $this->childOf($parent, $this->claudeAgent('haiku'));

        $this->choose($parent, 600_000);

        $this->assertSame([600_000, 600_000], $this->sizeOf($child));
        $this->assertDatabaseHas('agents', ['id' => $child->id, 'compact_window' => 0]);
    }

    public function test_a_child_whose_model_takes_less_gets_the_most_its_model_takes(): void
    {
        $parent = $this->claudeAgent();
        $child = $this->childOf($parent, $this->codexChild());

        $this->choose($parent, 600_000);

        $this->assertSame([200_000, 600_000], $this->sizeOf($child));
    }

    public function test_a_grandchild_behind_another_driver_takes_the_size_chosen_above(): void
    {
        $parent = $this->claudeAgent();
        $child = $this->childOf($parent, $this->codexChild());
        $grandchild = $this->childOf($child, $this->claudeAgent());

        $this->choose($parent, 600_000);

        $this->assertSame([600_000, 600_000], $this->sizeOf($grandchild));
    }

    public function test_a_claude_child_of_a_codex_parent_takes_its_size(): void
    {
        $parent = $this->codexChild();
        $child = $this->childOf($parent, $this->claudeAgent());

        $this->choose($parent, 100_000);

        $this->assertSame([100_000, 100_000], $this->sizeOf($child));
    }

    public function test_a_change_of_the_parent_reaches_the_children_without_a_size_of_their_own(): void
    {
        $parent = $this->claudeAgent();
        $follower = $this->childOf($parent, $this->claudeAgent());
        $grandchild = $this->childOf($follower, $this->claudeAgent());
        $chosen = $this->childOf($parent, $this->claudeAgent());

        $this->choose($chosen, 500_000);
        $this->choose($parent, 600_000);
        $this->recordEvents();
        $this->choose($parent, 800_000);

        $this->assertSame([800_000, 800_000], $this->sizeOf($follower));
        $this->assertSame([800_000, 800_000], $this->sizeOf($grandchild));
        $this->assertSame([500_000, 500_000], $this->sizeOf($chosen));

        foreach ([$follower, $grandchild] as $agent) {
            $this->assertRaised(
                AgentInheritedSizeChanged::class,
                fn (AgentInheritedSizeChanged $event) => $event->actorId === $agent->actorId,
            );
        }

        // Its two followers, not the child with a size of its own.
        $this->assertRaisedTimes(AgentInheritedSizeChanged::class, 2);
        $this->assertRaisedTimes(AgentUpdated::class, 1);
    }

    public function test_a_child_goes_back_to_the_size_of_its_parent(): void
    {
        $parent = $this->claudeAgent();
        $child = $this->childOf($parent, $this->claudeAgent());

        $this->choose($parent, 600_000);
        $this->choose($child, 500_000);

        $this->assertSame([500_000, 500_000], $this->sizeOf($child));

        $this->choose($child, 0);

        $this->assertSame([600_000, 600_000], $this->sizeOf($child));
    }

    /**
     * A new agent on Claude.
     */
    private function claudeAgent(string $model = 'opus'): AgentResource
    {
        $accountId = $this->accounts['claude'] ??= $this->heldAccount(new ClaudeAccountProvider(), 'Claude');
        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: $model, effort: 'low');

        return $this->dispatch(new CreateAgentCommand($accountId, $data));
    }

    /**
     * A new agent on Codex with its smallest model.
     */
    private function codexChild(): AgentResource
    {
        $data = CreateAgentData::new(driver: AppServerDriver::class, model: 'gpt-6-luna', effort: 'low');

        $accountId = $this->accounts['codex'] ??= $this->codexAccount('Codex');

        return $this->dispatch(new CreateAgentCommand($accountId, $data));
    }

    /**
     * The child, made a child agent of the parent.
     */
    private function childOf(AgentResource $parent, AgentResource $child): AgentResource
    {
        $inbox = $this->openInbox('Work', [$parent, $child]);
        $digest = hash('sha256', $child->id);
        $data = AssignmentReceiptData::new(InboxSubject::of('7'), $digest, $digest);
        $command = new AssignAgentCommand($parent->id, $child->id, $inbox->id, 'Read the routes.', $data);

        $this->asActor($parent, fn () => $this->dispatch($command));

        return $child;
    }

    /**
     * Chooses the size for the agent, as its user does; 0 leaves it to its parent.
     */
    private function choose(AgentResource $agent, int $window): void
    {
        $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new(compactWindow: $window)));
    }

    /**
     * The size the agent compacts at, and the one asked for.
     *
     * @return array{int, int}
     */
    private function sizeOf(AgentResource $agent): array
    {
        $size = $this->app->make(ContextSizeReader::class)->ofActor($agent->actorId);

        return [$size->tokens, $size->asked];
    }
}
