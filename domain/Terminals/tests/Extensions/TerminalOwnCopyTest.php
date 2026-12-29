<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Extensions;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Terminals\Http\Extensions\TerminalOwnCopy;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TerminalOwnCopy::class)]
final class TerminalOwnCopyTest extends EngineTestCase
{
    use DispatchesLocalAgents;
    use OffersMachines;
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * @param  list<string>  $tools
     * @param  bool  $hasOwnCopy
     * @return void
     */
    #[TestWith([['read'], false])]
    #[TestWith([['read', 'write'], true])]
    public function test_a_child_on_the_users_machine_has_a_copy_of_its_own_when_it_changes_files(
        array $tools,
        bool $hasOwnCopy,
    ): void {
        $run = $this->startedClaudeChat(isInCopy: true);
        $parent = TerminalChat::query()->forAgent($run->actorId)->sole();
        $receipt = $this->dispatchedBy($parent, $tools);
        $child = Agent::query()->findOrFail($receipt->agentId);

        $chat = TerminalChat::query()->forAgent($child->actor_id)->sole();
        $copy = $this->app->make(TerminalOwnCopy::class)->ownCopyOf($child->actor_id);

        $this->assertSame($hasOwnCopy ? "{$chat->id}:0" : '', $copy->getOrElse(''));
        $this->assertTrue($this->app->make(TerminalOwnCopy::class)->ownCopyOf($parent->agent_actor_id)->isDefined());

        $chat->parent_actor_id = new None();
        $this->assertSame($hasOwnCopy, $chat->hasOwnCopy());
    }

    public function test_a_chosen_terminal_copy_does_not_depend_on_the_parent(): void
    {
        $chat = $this->startedParent();
        $chat->is_in_copy = true;

        $this->assertTrue($chat->hasOwnCopy());

        $chat->parent_actor_id = new Some($chat->agent_actor_id);
        $this->assertTrue($chat->hasOwnCopy());
    }

    public function test_a_copy_its_machine_set_up_before_the_start_is_left_alone(): void
    {
        $parent = $this->startedChat();
        $start = $this->startOnMachine($this->onlineMachine('Laptop 1'), $parent);

        $this->asActor($parent->actorId, fn () => $this->dispatch($start));

        $chat = TerminalChat::query()->findOrFail(MachineAgent::query()->sole()->terminal_chat_id);
        $actorId = $chat->agent_actor_id;

        $this->assertTrue($chat->hasOwnCopy());
        $this->assertTrue($this->app->make(TerminalOwnCopy::class)->ownCopyOf($actorId)->isEmpty());
    }
}
