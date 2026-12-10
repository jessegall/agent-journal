<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Agents\Inputs\AgentNarrated;
use App\Agents\Inputs\ContextCompacted;
use App\Agents\Inputs\FileEditRequested;
use App\Agents\Inputs\PromptSubmitted;
use App\Agents\Inputs\SessionEnded;
use App\Agents\Inputs\SessionStarted;
use App\Agents\Inputs\ShellCommandRequested;
use App\Agents\Inputs\SkillLoaded;
use App\Agents\Inputs\StopFailed;
use App\Agents\Inputs\StopRequested;
use App\Agents\Inputs\TerminalWorkRequested;
use App\Agents\Inputs\ToolFinished;
use App\Agents\Inputs\ToolRequested;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Drivers\Hooks\Contracts\HookResponder;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Decisions\Contracts\ReplyPiece;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\Inputs\Contracts\HookHandler;
use Generator;

/**
 * The shared defaults for state and behavior receivers.
 *
 * @deprecated
 */
abstract class StateParticipant implements HookHandler, HookResponder
{
    /**
     * Whether the state listens to the event, asked before its listener for it is called; a state that follows one subject
     * answers no for the events of any other, so its listeners need no check of their own.
     */
    public function listensTo(Event $event): bool
    {
        return true;
    }

    // ----------[ Lifecycle ]----------

    /**
     * The commands and events to answer once the state's frame first went live on its stack; none by default.
     *
     * @return Command<mixed>|Event|Generator<int, Command<mixed>|Event>|void
     */
    public function onEnter() {}

    /**
     * The commands and events to answer once the state's frame is the top live frame again after the frames above
     * it went; none by default.
     *
     * @return Command<mixed>|Event|Generator<int, Command<mixed>|Event>|void
     */
    public function onResume() {}

    /**
     * The commands and events to answer once the state's frame stopped being live: its work finished, it was popped or
     * its type was switched off; none by default.
     *
     * @return Command<mixed>|Event|Generator<int, Command<mixed>|Event>|void
     */
    public function onExit() {}

    // ----------[ Hooks ]----------

    /**
     * The agent's session started.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onSessionStarted(SessionStarted $input)
    {
        return StateReplyDecision::delegate();
    }

    /**
     * A prompt was handed to the agent, before it starts its turn on it.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onPromptSubmitted(PromptSubmitted $input)
    {
        return StateReplyDecision::delegate();
    }

    /**
     * The agent is about to run a shell line: deny it, rewrite it, or pass it on.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onShellCommandRequested(ShellCommandRequested $input)
    {
        return StateReplyDecision::delegate();
    }

    /**
     * The agent is about to create, change or remove files: deny it or pass it on.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onFileEditRequested(FileEditRequested $input)
    {
        return StateReplyDecision::delegate();
    }

    /**
     * The agent is about to call a tool that is no shell line, file edit or journal tool: deny it or pass it on.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onToolRequested(ToolRequested $input)
    {
        return StateReplyDecision::delegate();
    }

    /**
     * The agent wants to end its turn: a deny sends it back to work with the reason.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onStopRequested(StopRequested $input)
    {
        return StateReplyDecision::delegate();
    }

    /**
     * The agent's context was compacted, so what it was told before may be gone.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onContextCompacted(ContextCompacted $input)
    {
        return StateReplyDecision::delegate();
    }

    /**
     * A tool call of the agent ended; nothing can be refused any more, only noted or answered with lines.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onToolFinished(ToolFinished $input)
    {
        return StateReplyDecision::delegate();
    }

    /**
     * A tool call of the agent ended by loading one of its handed skills whole, as its driver reports it.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onSkillLoaded(SkillLoaded $input)
    {
        return StateReplyDecision::delegate();
    }

    /**
     * The agent wrote a piece of mid-turn text.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onAgentNarrated(AgentNarrated $input)
    {
        return StateReplyDecision::delegate();
    }

    /**
     * The driver stopped after reporting a failure.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onStopFailed(StopFailed $input)
    {
        return StateReplyDecision::delegate();
    }

    /**
     * The agent's session ended.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onSessionEnded(SessionEnded $input)
    {
        return StateReplyDecision::delegate();
    }

    /**
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onTerminalWorkRequested(TerminalWorkRequested $input)
    {
        return StateReplyDecision::delegate();
    }
}
