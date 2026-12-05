<?php

declare(strict_types=1);

namespace Tests\Unit\States;

use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\HookInput;
use App\Agents\Inputs\PromptSubmitted;
use App\Agents\Inputs\ShellCommandRequested;
use App\Drivers\Hooks\Enums\ReplyType;
use App\Drivers\Inputs\Dtos\PromptDetails;
use App\Processes\Dtos\ShellCommand;
use App\Processes\Enums\ShellDialect;
use App\Shell\Enums\ParseOutcome;
use App\States\AgentStack;
use App\States\AgentState;
use App\States\Behaviors\Behaviour;
use App\States\Contracts\FrameFactory;
use App\States\Data\StackTarget;
use App\States\Decisions\ContextLine;
use App\States\Decisions\Decision;
use App\States\Exceptions\InvalidHookReply;
use App\States\Frames\Frame;
use App\States\HookReply;
use App\Support\Inputs\Data\HookIdentity;
use Carbon\CarbonImmutable;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FrameHookReceiversTest extends TestCase
{
    public const string SIBLING_LINE = 'sibling line';

    /** @return iterable<string, array{Decision, Decision, ReplyType}> */
    public static function decisions(): iterable
    {
        yield 'state allows' => [Decision::allow(), Decision::deny('sibling'), ReplyType::Allow];

        yield 'state denies' => [Decision::deny('state'), Decision::allow(), ReplyType::Deny];

        yield 'behavior alone decides' => [Decision::delegate(), Decision::allow(), ReplyType::Allow];

        yield 'frame allow supersedes sibling rewrite' => [Decision::rewrite('ls'), Decision::allow(), ReplyType::Allow];
    }

    #[DataProvider('decisions')]
    public function test_a_frame_runs_siblings_in_order_before_a_winner_stops_the_walk(
        Decision $stateDecision,
        Decision $behaviourDecision,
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
        $rewrite = $this->state(Decision::rewrite('ls'), Decision::delegate());
        $allow = $this->state(Decision::allow(), Decision::delegate());
        $deny = $this->state(Decision::deny('lower'), Decision::delegate());

        $allowed = $this->reply($this->shellHook(), $allow, $rewrite);
        $refused = $this->reply($this->shellHook(), $deny, $rewrite);

        self::assertSame('ls', $allowed->decision->replacementLine());
        self::assertSame(ReplyType::Deny, $refused->decision->replyType());
    }

    public function test_even_a_losing_sibling_cannot_rewrite_a_prompt(): void
    {
        $hook = new HookIdentity('agent', 'session', 'hook', 'digest');
        $prompt = new PromptDetails('prompt', 'Continue', null);
        $input = new PromptSubmitted($hook, $prompt);
        $state = $this->state(Decision::allow(), Decision::rewrite('ls'));

        $this->expectException(InvalidHookReply::class);

        $this->reply($input, $state);
    }

    private function reply(HookInput $input, AgentState ...$states): HookReply
    {
        $enteredAt = CarbonImmutable::now();
        $bottom = $this->state(Decision::deny('bottom'), Decision::delegate());
        $frames = [new Frame('root', 'root', $bottom, $enteredAt, isBottom: true)];

        foreach ($states as $index => $state) {
            $number = $index + 1;
            $frames[] = new Frame("work-{$number}", 'work', $state, $enteredAt);
        }

        $factory = $this->createStub(FrameFactory::class);
        $target = new StackTarget('agent', 'session');
        $stack = new AgentStack($frames, $factory, $target);
        $texts = $this->createStub(AgentTextRenderer::class);
        $texts->method('render')->willReturn(self::SIBLING_LINE);

        return $stack->reply($input, $texts);
    }

    private function shellHook(): ShellCommandRequested
    {
        $hook = new HookIdentity('agent', 'session', 'hook', 'digest');
        $shell = new ShellCommand('pwd', ShellDialect::Sh, ParseOutcome::Complete, []);

        return new ShellCommandRequested($hook, $shell, '/');
    }

    private function state(Decision $state, Decision $behaviour): AgentState
    {
        return new class($state, $behaviour) extends AgentState
        {
            public function __construct(private Decision $state, private Decision $behaviour) {}

            public function behaviours(): array
            {
                return [new class($this->behaviour) extends Behaviour
                {
                    public function __construct(private Decision $decision) {}

                    /** @return Generator<int, ContextLine|Decision> */
                    public function onShellCommandRequested(ShellCommandRequested $input): Generator
                    {
                        yield $this->decision;

                        yield new ContextLine(FrameHookReceiversTest::SIBLING_LINE);
                    }

                    public function onPromptSubmitted(PromptSubmitted $input): Decision
                    {
                        return $this->decision;
                    }
                }];
            }

            public function onShellCommandRequested(ShellCommandRequested $input): Decision
            {
                return $this->state;
            }

            public function onPromptSubmitted(PromptSubmitted $input): Decision
            {
                return $this->state;
            }
        };
    }
}
