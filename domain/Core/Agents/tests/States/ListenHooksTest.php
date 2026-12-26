<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Commands\ListenHooks\ListenHooksCommand;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\Tests\Support\ReadsOverview;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ListenHooksCommand::class)]
final class ListenHooksTest extends EngineTestCase
{
    use ReadsOverview;
    use SeedsAccounts;

    public function test_hooks_in_one_go_leave_the_same_stack_and_get_the_same_responses_as_one_by_one(): void
    {
        $this->actor();

        $alone = $this->agentAtWork();
        $together = $this->agentAtWork();
        $calls = self::callsOfWork();

        $responsesAlone = array_map(
            fn (HookCall $call): HookResponse => $this->dispatch(new ListenHookCommand($alone->actorId(), $call)),
            $calls,
        );

        $responsesTogether = $this->dispatch(new ListenHooksCommand($together->actorId(), $calls));

        $this->assertCount(count($calls), $responsesTogether);
        $this->assertSame(self::decisionsOf($responsesAlone), self::decisionsOf($responsesTogether));
        $this->assertSame($this->stackOf($alone), $this->stackOf($together));
    }

    public function test_no_hooks_change_nothing(): void
    {
        $this->actor();

        $agent = $this->agentAtWork();
        $stack = $this->stackOf($agent);

        $this->assertSame([], $this->dispatch(new ListenHooksCommand($agent->actorId(), [])));
        $this->assertSame($stack, $this->stackOf($agent));
    }

    /**
     * An agent that read its overview, so its tools are not held.
     */
    private function agentAtWork(): Actor
    {
        $agent = $this->agentActor();

        $this->readOverviewAs($agent);

        return $agent;
    }

    /**
     * Twelve edits, enough to count and to be reminded, with a read and a tool of the journal between them.
     *
     * @return list<HookCall>
     */
    private static function callsOfWork(): array
    {
        $calls = [];

        for ($edit = 1; $edit <= 12; $edit++) {
            $calls[] = self::callOf('PreToolUse', 'Edit', ToolType::Write);
            $calls[] = self::callOf('PostToolUse', 'Edit', ToolType::Write);
        }

        $calls[] = self::callOf('PostToolUse', 'Read', ToolType::Read);
        $calls[] = self::callOf('PreToolUse', 'mcp__journal__tasks_index', ToolType::Journal);
        $calls[] = self::callOf('PostToolUse', 'mcp__journal__tasks_index', ToolType::Journal);

        return $calls;
    }

    /**
     * A hook about the tool.
     */
    private static function callOf(string $event, string $tool, ToolType $type): HookCall
    {
        return new HookCall($event, [], $type, toolName: new Some($tool));
    }

    /**
     * The decision, the reason and the lines of each response.
     *
     * @param  list<HookResponse>  $responses
     * @return list<array{string, string, string}>
     */
    private static function decisionsOf(array $responses): array
    {
        return array_map(static fn (HookResponse $response): array => [
            $response->decision->value,
            $response->reason->getOrElse(''),
            $response->context->getOrElse(''),
        ], $responses);
    }

    /**
     * The states of the actor with their values, the bottom one first.
     *
     * @param  Actor  $actor
     * @return array<int, array{string, array<array-key, mixed>}>
     */
    private function stackOf(Actor $actor): array
    {
        return ActorFrame::query()->forActor($actor->actorId())->orderBy('depth')->get()
            ->map(static fn (ActorFrame $frame): array => [$frame->type, $frame->data])
            ->all();
    }
}
