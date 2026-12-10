<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\States;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\HookInput;
use App\Agents\Inputs\PromptSubmitted;
use App\Agents\Inputs\ShellCommandRequested;
use App\Deprecated\Bus\Contracts\ChildOperation;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Deprecated\Drivers\Inputs\Dtos\PromptDetail;
use App\Deprecated\Processes\Dtos\ShellCommand;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Shell\Enums\ParseOutcome;
use App\Deprecated\States\AgentStack;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Behaviors\Behaviour;
use App\Deprecated\States\Contracts\FrameFactory;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Decisions\ContextLine;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\Exceptions\InvalidHookReply;
use App\Deprecated\States\Frames\Frame;
use App\Deprecated\States\HookReply;
use App\Deprecated\States\KeptChild;
use App\Deprecated\Support\Inputs\Data\HookIdentity;
use Carbon\CarbonImmutable;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Deprecated\Unit\States\FrameHookReceiversTest;

final class FrameHookReceiversTest extends TestCase
{
    public const string SIBLING_LINE = 'sibling line';

    /** @return iterable<string, array{StateReplyDecision, StateReplyDecision, ReplyType}> */
    public static function decisions(): iterable
    {
        yield 'state allows' => [StateReplyDecision::allow(), StateReplyDecision::deny('sibling'), ReplyType::Allow];
        yield 'state denies' => [StateReplyDecision::deny('state'), StateReplyDecision::allow(), ReplyType::Deny];
        yield 'behavior alone decides' => [StateReplyDecision::delegate(), StateReplyDecision::allow(), ReplyType::Allow];
        yield 'frame allow supersedes sibling rewrite' => [StateReplyDecision::rewrite('ls'), StateReplyDecision::allow(), ReplyType::Allow];
    }

    #[DataProvider('decisions')]
    public function test_a_frame_runs_siblings_in_order_before_a_winner_stops_the_walk(
        StateReplyDecision $stateDecision,
        StateReplyDecision $behaviourDecision,
        ReplyType $expected,
    ): void {
        $state = $this->state($stateDecision, $behaviourDecision);

        $reply = $this->reply($this->shellHook(), $state);

        self::assertSame($expected, $reply->decision->replyType());
        self::assertSame([self::SIBLING_LINE], $reply->context);
        self::assertSame(['work-1', 'work-1'], array_column($reply->steps, 'frameId'));
    }

    public function test_a_lower_allow_keeps_a_higher_rewrite_and_a_lower_denial_overrides_it(): void
    {
        $rewrite = $this->state(StateReplyDecision::rewrite('ls'), StateReplyDecision::delegate());
        $allow = $this->state(StateReplyDecision::allow(), StateReplyDecision::delegate());
        $deny = $this->state(StateReplyDecision::deny('lower'), StateReplyDecision::delegate());

        $allowed = $this->reply($this->shellHook(), $allow, $rewrite);
        $refused = $this->reply($this->shellHook(), $deny, $rewrite);

        self::assertSame('ls', $allowed->decision->replacementLine());
        self::assertSame(ReplyType::Deny, $refused->decision->replyType());
    }

    public function test_even_a_losing_sibling_cannot_rewrite_a_prompt(): void
    {
        $hook = new HookIdentity('agent', 'session', 'hook', 'digest');
        $prompt = new PromptDetail('prompt', 'Continue');
        $input = new PromptSubmitted($hook, $prompt);
        $state = $this->state(StateReplyDecision::allow(), StateReplyDecision::rewrite('ls'));

        $this->expectException(InvalidHookReply::class);

        $this->reply($input, $state);
    }

    private function reply(HookInput $input, AgentState ...$states): HookReply
    {
        $enteredAt = CarbonImmutable::now();
        $bottom = $this->state(StateReplyDecision::deny('bottom'), StateReplyDecision::delegate());
        $frames = [new Frame('root', 'root', $bottom, $enteredAt, isBottom: true)];

        foreach (array_values($states) as $index => $state) {
            $number = $index + 1;
            $frames[] = new Frame("work-{$number}", 'work', $state, $enteredAt);
        }

        $factory = $this->createStub(FrameFactory::class);
        $target = new StackTarget('agent', 'session');
        $stack = new AgentStack($frames, $factory, $target);
        $texts = $this->createStub(AgentTextRenderer::class);
        $texts->method('render')->willReturn(self::SIBLING_LINE);

        return $stack->reply($input, $texts, self::keptChild(...));
    }

    private function shellHook(): ShellCommandRequested
    {
        $hook = new HookIdentity('agent', 'session', 'hook', 'digest');
        $shell = new ShellCommand('pwd', ShellDialect::Sh, ParseOutcome::Complete, []);

        return new ShellCommandRequested($hook, $shell, '/');
    }

    private function state(StateReplyDecision $state, StateReplyDecision $behaviour): AgentState
    {
        return new class($state, $behaviour) extends AgentState
        {
            public function __construct(private StateReplyDecision $state, private StateReplyDecision $behaviour) {}

            public function behaviours(): array
            {
                return [new class($this->behaviour) extends Behaviour
                {
                    public function __construct(private StateReplyDecision $decision) {}

                    /** @return Generator<int, ContextLine|StateReplyDecision> */
                    public function onShellCommandRequested(ShellCommandRequested $input): Generator
                    {
                        yield $this->decision;
                        yield new ContextLine(FrameHookReceiversTest::SIBLING_LINE);
                    }

                    public function onPromptSubmitted(PromptSubmitted $input): StateReplyDecision
                    {
                        return $this->decision;
                    }
                }];
            }

            public function onShellCommandRequested(ShellCommandRequested $input): StateReplyDecision
            {
                return $this->state;
            }

            public function onPromptSubmitted(PromptSubmitted $input): StateReplyDecision
            {
                return $this->state;
            }
        };
    }

    /**
     * The states these tests drive yield no command their reply needs, so a declared child only keeps its command.
     *
     * @param  Command<mixed>  $command
     */
    private static function keptChild(string $origin, Command $command): ChildOperation
    {
        return new KeptChild(static fn (): null => null);
    }
}
