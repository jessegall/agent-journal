<?php

declare(strict_types=1);

namespace App\Drivers\Hooks;

use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\HookInput;
use App\Agents\Inputs\ToolFinished;
use App\Drivers\Contracts\DriverCall;
use App\Drivers\Hooks\Dtos\HookPayload;
use App\Drivers\Hooks\Enums\HookEvent;
use App\States\HookReply;
use App\Support\Inputs\Data\ToolResult;
use App\Support\Inputs\Dtos\HookIdentity;
use Closure;

/**
 * A native call the journal answers: the input for the walk, and how the driver's reply is rendered from the answer.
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
        return DriverReplies::observation(HookEvent::SessionStart, $reply, $texts);
    }

    /**
     * A finished tool call the journal guards, answered as an observation.
     */
    public static function forFinishedTool(HookIdentity $hook, HookPayload $hookInput): self
    {
        $finishedTool = new ToolResult(
            $hookInput->toolNameText(),
            $hookInput->toolOutcome(),
            $hookInput->toolArguments(),
        );

        return new self(
            new ToolFinished($hook, $finishedTool),
            fn (HookReply $reply, AgentTextRenderer $texts) => DriverReplies::observation(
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
