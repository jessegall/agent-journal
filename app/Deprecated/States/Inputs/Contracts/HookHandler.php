<?php

declare(strict_types=1);

namespace App\Deprecated\States\Inputs\Contracts;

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
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Decisions\Contracts\ReplyPiece;
use Generator;

/**
 * Whatever answers hooks, one method per hook; the agent states implement it. A method answers with a decision, a
 * context or message line, a command or an event to run after the hook, several of those to yield with at most one
 * decision, last. It always answers: a delegate passes the hook to the state below.
 *
 * @deprecated
 */
interface HookHandler
{
    /**
     * The agent's session started.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onSessionStarted(SessionStarted $input);

    /**
     * A prompt was handed to the agent, before it starts its turn on it.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onPromptSubmitted(PromptSubmitted $input);

    /**
     * The agent is about to run a shell line: deny it, rewrite it, or pass it on.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onShellCommandRequested(ShellCommandRequested $input);

    /**
     * The agent is about to call a tool that is no shell line, file edit or journal tool: deny it or pass it on.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onToolRequested(ToolRequested $input);

    /**
     * The agent is about to create, change or remove files: deny it or pass it on.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onFileEditRequested(FileEditRequested $input);

    /**
     * The agent wants to end its turn: a deny sends it back to work with the reason.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onStopRequested(StopRequested $input);

    /**
     * The agent's context was compacted, so what it was told before may be gone.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onContextCompacted(ContextCompacted $input);

    /**
     * A tool call of the agent ended; nothing can be refused any more, only noted or answered with lines.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onToolFinished(ToolFinished $input);

    /**
     * A tool call of the agent ended by loading one of its handed skills whole, as its driver reports it.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onSkillLoaded(SkillLoaded $input);

    /**
     * The agent wrote a piece of mid-turn text.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onAgentNarrated(AgentNarrated $input);

    /**
     * The driver stopped after reporting a failure.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onStopFailed(StopFailed $input);

    /**
     * The agent's session ended.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onSessionEnded(SessionEnded $input);

    /**
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|void
     */
    public function onTerminalWorkRequested(TerminalWorkRequested $input);
}
