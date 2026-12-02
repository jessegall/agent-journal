<?php

declare(strict_types=1);

namespace App\States\Inputs\Contracts;

use App\Bus\Contracts\Command;
use App\States\AgentState;
use App\States\Contracts\Events\Event;
use App\States\Decisions\Contracts\AnswerPart;
use App\Support\Inputs\ContextCompacted;
use App\Support\Inputs\FileEditRequested;
use App\Support\Inputs\PromptSubmitted;
use App\Support\Inputs\SessionEnded;
use App\Support\Inputs\SessionStarted;
use App\Support\Inputs\ShellCommandRequested;
use App\Support\Inputs\StopRequested;
use App\Support\Inputs\ToolFinished;
use App\Support\Inputs\ToolRequested;
use Generator;

/**
 * Whatever answers hooks, one method per hook; the agent states implement it. A method answers with a decision, a
 * context or message line, a command or an event to run after the hook, several of those to yield with at most one
 * decision, last. It always answers: a delegate passes the hook to the state below.
 */
interface HookHandler
{
    /**
     * The agent's session started.
     *
     * @return AnswerPart|Command<mixed>|Event|AgentState|Generator<int, AnswerPart|Command<mixed>|Event|AgentState>|void
     */
    public function onSessionStarted(SessionStarted $input);

    /**
     * A prompt was handed to the agent, before it starts its turn on it.
     *
     * @return AnswerPart|Command<mixed>|Event|AgentState|Generator<int, AnswerPart|Command<mixed>|Event|AgentState>|void
     */
    public function onPromptSubmitted(PromptSubmitted $input);

    /**
     * The agent is about to run a shell line: deny it, rewrite it, or pass it on.
     *
     * @return AnswerPart|Command<mixed>|Event|AgentState|Generator<int, AnswerPart|Command<mixed>|Event|AgentState>|void
     */
    public function onShellCommandRequested(ShellCommandRequested $input);

    /**
     * The agent is about to call a tool that is no shell line, file edit or journal tool: deny it or pass it on.
     *
     * @return AnswerPart|Command<mixed>|Event|AgentState|Generator<int, AnswerPart|Command<mixed>|Event|AgentState>|void
     */
    public function onToolRequested(ToolRequested $input);

    /**
     * The agent is about to create, change or remove files: deny it or pass it on.
     *
     * @return AnswerPart|Command<mixed>|Event|AgentState|Generator<int, AnswerPart|Command<mixed>|Event|AgentState>|void
     */
    public function onFileEditRequested(FileEditRequested $input);

    /**
     * The agent wants to end its turn: a deny sends it back to work with the reason.
     *
     * @return AnswerPart|Command<mixed>|Event|AgentState|Generator<int, AnswerPart|Command<mixed>|Event|AgentState>|void
     */
    public function onStopRequested(StopRequested $input);

    /**
     * The agent's context was compacted, so what it was told before may be gone.
     *
     * @return AnswerPart|Command<mixed>|Event|AgentState|Generator<int, AnswerPart|Command<mixed>|Event|AgentState>|void
     */
    public function onContextCompacted(ContextCompacted $input);

    /**
     * A tool call of the agent ended; nothing can be refused any more, only noted or answered with lines.
     *
     * @return AnswerPart|Command<mixed>|Event|AgentState|Generator<int, AnswerPart|Command<mixed>|Event|AgentState>|void
     */
    public function onToolFinished(ToolFinished $input);

    /**
     * The agent's session ended.
     *
     * @return AnswerPart|Command<mixed>|Event|AgentState|Generator<int, AnswerPart|Command<mixed>|Event|AgentState>|void
     */
    public function onSessionEnded(SessionEnded $input);
}
