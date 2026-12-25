<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Core\Agents\Commands\NoticeProcessLine\NoticeProcessLineCommand;
use Domain\Core\Agents\Events\AgentsWaitedInLine;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Agents\Tests\Support\SeedsProcessLines;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(NoticeProcessLineCommand::class)]
final class NoticeProcessLineTest extends EngineTestCase
{
    use SeedsAssignments;
    use SeedsProcessLines;

    public function test_the_main_agent_is_warned_of_the_line_without_the_output_of_other_chats(): void
    {
        [$parent, $child] = $this->assignedFamily();
        $stranger = $this->agentOn($this->codexAccount('Elsewhere'));

        $this->recordEvents();
        $this->dispatch(new NoticeProcessLineCommand(
            [
                $this->waitingAgent($child->actorId, 12),
                $this->waitingAgent($child->actorId, 5, new Some('01mabcdefghjkmnpqrstvwxyza')),
                $this->waitingAgent($stranger->actorId, 30),
            ],
            [
                $this->runningProcess($child->actorId, 'frontend tests', 'waiting for the browser'),
                $this->runningProcess($stranger->actorId, 'their build', 'a private line'),
            ],
        ));

        $this->assertRaised(
            AgentsWaitedInLine::class,
            function (AgentsWaitedInLine $line) use ($parent, $child, $stranger): bool {
                $this->assertSame([$parent->actorId, '7', 17], [$line->actorId, $line->inboxId, $line->minutes]);
                $this->assertStringContainsString("{$child->name} (12 min)", $line->warning);
                $this->assertStringContainsString('frontend tests', $line->warning);
                $this->assertStringContainsString('waiting for the browser', $line->warning);
                $this->assertStringContainsString('their build', $line->warning);
                $this->assertStringContainsString($stranger->name, $line->warning);
                $this->assertStringNotContainsString('a private line', $line->warning);

                return true;
            },
        );
    }

    public function test_the_main_agent_itself_counts_as_one_that_waits(): void
    {
        [$parent, $child] = $this->assignedFamily();

        $this->recordEvents();
        $this->dispatch(new NoticeProcessLineCommand(
            [$this->waitingAgent($parent->actorId, 9), $this->waitingAgent($child->actorId, 8)],
            [],
        ));

        $this->assertRaised(
            AgentsWaitedInLine::class,
            static fn (AgentsWaitedInLine $line): bool => $line->actorId === $parent->actorId
                && $line->inboxId === '9'
                && $line->minutes === 17,
        );
    }

    public function test_agents_of_two_unrelated_chats_are_not_added_up(): void
    {
        [, $child] = $this->assignedFamily();
        $stranger = $this->agentOn($this->codexAccount('Elsewhere'));

        $this->recordEvents();
        $this->dispatch(new NoticeProcessLineCommand(
            [$this->waitingAgent($child->actorId, 40), $this->waitingAgent($stranger->actorId, 40)],
            [],
        ));

        $this->assertNotRaised(AgentsWaitedInLine::class);
    }
}
