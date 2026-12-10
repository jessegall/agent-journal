<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\HookInput;
use App\Agents\Inputs\ToolFinished;
use App\Deprecated\Drivers\Contracts\DriverAdapter;
use App\Deprecated\Drivers\Contracts\DriverCall;
use App\Deprecated\Drivers\Hooks\Dtos\HookPayload;
use App\Deprecated\Drivers\Hooks\Enums\HookEvent;
use App\Deprecated\Drivers\Hooks\Enums\ToolOutcome;
use App\Deprecated\States\HookReply;
use App\Deprecated\Support\Inputs\Data\DriverToolInput;
use App\Deprecated\Support\Inputs\Data\HookIdentity;
use App\Deprecated\Support\Inputs\Data\ToolResult;
use Closure;
use App\Deprecated\Drivers\Hooks\DriverReply;
use App\Deprecated\Drivers\Hooks\DriverReplyShape;

/**
 * A native call the journal answers: the input for the walk, and how the driver's reply is rendered from the answer.
 *
 * @deprecated
 */
final readonly class GuardedCall implements DriverCall
{
    /**
     * @param  Closure(HookReply, AgentTextRenderer): DriverReply  $render
     */
    public function __construct(
        public HookInput $input,
        public Closure $render,
    ) {}

    /**
     * A driver's SessionStart: a context compacted or a session start, its reply drawn as the driver's observation.
     */
    public static function sessionStart(HookPayload $hookInput, HookIdentity $hook): self
    {
        $input = $hookInput->startInput($hook);

        return new self($input, self::observation(...));
    }

    private static function observation(HookReply $reply, AgentTextRenderer $texts): DriverReply
    {
        return DriverReplyShape::observation(HookEvent::SessionStart, $reply, $texts);
    }

    /**
     * A requested shell or edit call the journal guards, its reply drawn by the driver as a shell answer.
     */
    public static function forShell(HookInput $requested, DriverToolInput $original, DriverAdapter $adapter): self
    {
        return new self(
            $requested,
            fn (HookReply $reply, AgentTextRenderer $texts) => $adapter->renderShell($reply, $original, $texts),
        );
    }

    /**
     * A finished tool call the journal guards, answered as an observation.
     */
    public static function forFinishedTool(HookIdentity $hook, HookPayload $hookInput, ToolOutcome $outcome): self
    {
        $finishedTool = new ToolResult(
            $hookInput->toolNameText(),
            $outcome,
            $hookInput->toolArguments(),
        );

        return new self(
            new ToolFinished($hook, $finishedTool),
            fn (HookReply $reply, AgentTextRenderer $texts) => DriverReplyShape::observation(
                HookEvent::PostToolUse,
                $reply,
                $texts,
            ),
        );
    }

    public function walksStack(): bool
    {
        return true;
    }

    public function replyWith(Closure $byJournal): DriverReply
    {
        return $byJournal($this->input, $this->render);
    }
}
