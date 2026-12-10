<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Assertions;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\Dtos\AgentText;
use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Deprecated\States\AgentStack;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Contracts\FrameFactory;
use App\Deprecated\States\Frames\Frame;
use App\Deprecated\States\HookReply;
use App\Deprecated\Support\Storage\Data\WalkStep;
use Illuminate\Container\Container;
use PHPUnit\Framework\Assert as PHPUnit;
use Tests\Deprecated\Support\Assertions\Facts\StateFact;
use Tests\Deprecated\Support\Seeding\Exceptions\FixtureRefused;
use Tests\Deprecated\Support\TestText;
use Tests\Deprecated\Support\Assertions\Assert;

/**
 * A state's frame and its stack after one step, against the stack before it: the state's own values are its facts,
 * and the frame, the stack and the answer the last hook got are asserted beside them. Like the journal's root, it
 * passes a value nobody touched.
 */
final class StateAssert extends Assert
{
    public function __construct(
        private readonly AgentState $state,
        private readonly string $frameId,
        private readonly AgentStack $before,
        private readonly AgentStack $after,
        private readonly HookReply|null $reply,
        private readonly string $lastStep,
    ) {
        parent::__construct(new StateFact($after, $frameId), self::frameOf($state)->typeKey, false);
    }

    /**
     * The frame is on the stack, its work not done and its state switched on.
     */
    public function isLive(): static
    {
        PHPUnit::assertTrue($this->frame()->isLive(), "The state {$this->typeKeyOfState()} is not live.");

        return $this;
    }

    public function isOnTop(): static
    {
        PHPUnit::assertSame(
            $this->frameId,
            $this->after->top()->id,
            "The state {$this->typeKeyOfState()} is not on top.",
        );

        return $this;
    }

    /**
     * The frame is live under another live frame, which a hook asks first.
     */
    public function isCovered(): static
    {
        $this->isLive();
        PHPUnit::assertNotSame(
            $this->frameId,
            $this->after->top()->id,
            "The state {$this->typeKeyOfState()} is on top.",
        );

        return $this;
    }

    /**
     * The frame came back on top under the same id, after the step removed the frame that covered it.
     */
    public function isResumed(): static
    {
        $this->isOnTop();
        PHPUnit::assertNotSame(
            $this->frameId,
            $this->before->top()->id,
            "The state {$this->typeKeyOfState()} was on top already.",
        );

        return $this;
    }

    /**
     * The frame finished its work and the stack still keeps it.
     */
    public function isFinished(): static
    {
        PHPUnit::assertTrue($this->frame()->isFinished(), "The state {$this->typeKeyOfState()} has not finished.");

        return $this;
    }

    /**
     * The frame is gone from the stack.
     */
    public function isPopped(): static
    {
        PHPUnit::assertNotContains(
            $this->frameId,
            $this->after->frameIds(),
            "The state {$this->typeKeyOfState()} is still on the stack.",
        );

        return $this;
    }

    /**
     * The step put a new frame of the state's type and subject on the stack; one that was there before does not count.
     */
    public function pushed(AgentState $state): static
    {
        $sought = self::frameOf($state);
        $previousIds = array_fill_keys($this->before->frameIds(), true);
        $new = array_filter(
            $this->after->frames(),
            fn (Frame $frame) => ! $frame->isBottom() && ! isset($previousIds[$frame->id]) && $frame->isFor($sought),
        );

        PHPUnit::assertNotSame([], $new, "The step pushed no {$sought->typeKey} frame.");

        return $this;
    }

    /**
     * A frame of the state's type and subject is on the stack, whenever it came.
     */
    public function present(AgentState $state): static
    {
        $sought = self::frameOf($state);
        $present = array_filter($this->after->frames(), fn (Frame $frame) => $frame->isFor($sought));

        PHPUnit::assertNotSame([], $present, "No {$sought->typeKey} frame is on the stack.");

        return $this;
    }

    /**
     * What the frame and its receivers answered before any frame below it had a say.
     */
    public function replies(ReplyType $expected): static
    {
        $hookedStates = array_values(
            array_filter($this->hookReply()->steps, fn (WalkStep $step) => $step->frameId === $this->frameId),
        );

        PHPUnit::assertNotSame([], $hookedStates, "The state {$this->typeKeyOfState()} was not asked the last hook.");
        $terminal = array_find($hookedStates, static fn (WalkStep $step) => $step->reply->endsFrameWalk());
        $rewrite = array_find($hookedStates, static fn (WalkStep $step) => $step->reply === ReplyType::Rewrite);
        $reply = $terminal ?? $rewrite ?? $hookedStates[0];

        PHPUnit::assertSame($expected, $reply->reply);

        return $this;
    }

    /**
     * What the stack as a whole answered the last hook.
     */
    public function stackReplies(ReplyType $expected): static
    {
        PHPUnit::assertSame($expected, $this->hookReply()->decision->replyType());

        return $this;
    }

    /**
     * The stack refused the last hook with a reason that holds these words.
     */
    public function refuses(string $words): static
    {
        $haystack = TestText::words($this->hookReply()->decision->refusalReason());
        PHPUnit::assertStringContainsString(
            $words,
            $haystack,
        );

        return $this;
    }

    /**
     * The answer carries this agent text, or the text of this key, as one of its context lines.
     */
    public function notifies(AgentText|string $text): static
    {
        PHPUnit::assertContains($this->renderNotice($text), $this->hookReply()->context);

        return $this;
    }

    public function omitsNotice(AgentText|string $text): static
    {
        PHPUnit::assertNotContains($this->renderNotice($text), $this->hookReply()->context);

        return $this;
    }

    private function renderNotice(AgentText|string $text): string
    {
        $renderer = Container::getInstance()->make(AgentTextRenderer::class);

        return $renderer->render(AgentText::fromString($text));
    }

    private function hookReply(): HookReply
    {
        return $this->reply ?? throw FixtureRefused::noHookReply($this->lastStep);
    }

    private function frame(): Frame
    {
        foreach ($this->after->frames() as $frame) {
            if ($frame->id === $this->frameId) {
                return $frame;
            }
        }

        PHPUnit::fail('The state '.$this->state::class.' is not on the stack.');
    }

    private function typeKeyOfState(): string
    {
        return self::frameOf($this->state)->typeKey;
    }

    /**
     * The frame the state would be pushed as, whose type and subject a frame on the stack is matched by.
     */
    private static function frameOf(AgentState $state): Frame
    {
        return Container::getInstance()->make(FrameFactory::class)->frameOf($state);
    }
}
