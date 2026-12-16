<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookResponse;
use App\Engine\States\Exceptions\StateRefused;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * What a walk of a stack gathered: the answer of the frame that decided, the context lines, the child states to push,
 * the commands to send after the commit, and how many frames from the top the walk reached.
 */
final class WalkResult
{
    public HookDecision $decision = HookDecision::Neutral;

    /**
     * @var Option<string>
     */
    public Option $reason;

    public int $reachedFrames = 0;

    /**
     * @var list<string>
     */
    public array $context = [];

    /**
     * Who may read the context lines, joined from the receivers that gave them at a session start.
     */
    public ContextAccess $access;

    /**
     * The states each frame yielded, by the frame's place from the top.
     *
     * @var array<int, list<ActorState>>
     */
    public array $children = [];

    /**
     * The line the requested shell tool runs in place of the one asked for, when a state rewrote it.
     *
     * @var Option<string>
     */
    public Option $shellCommand;

    /**
     * The messages the states sent, and the batches of commands they run in the walk's own transaction.
     *
     * @var list<BusMessage|AtomicCommandBatch>
     */
    public array $messages = [];

    private HookDecision $frameDecision = HookDecision::Neutral;

    /**
     * @var Option<string>
     */
    private Option $frameReason;

    public function __construct()
    {
        $this->reason = None::create();
        $this->frameReason = None::create();
        $this->shellCommand = None::create();
        $this->access = new ContextAccess();
    }

    /**
     * Takes what one receiver yielded.
     */
    public function add(StateReceiver $receiver, mixed $yielded): void
    {
        match (true) {
            $yielded instanceof StateResponse => $this->decideFrame($yielded),
            $yielded instanceof ContextLine => $this->context[] = $yielded->text,
            $yielded instanceof ShellLineRewrite => $this->shellCommand = new Some($yielded->command),
            $yielded instanceof ActorState => $this->children[$this->reachedFrames][] = $yielded,
            $yielded instanceof BusMessage, $yielded instanceof AtomicCommandBatch => $this->messages[] = $yielded,
            default => throw StateRefused::strangeYield($receiver::class, get_debug_type($yielded)),
        };
    }

    /**
     * Ends a frame: whether its receivers allowed or refused, which ends the walk.
     */
    public function finishFrame(): bool
    {
        $this->reachedFrames++;

        $hasDecided = $this->frameDecision->isNot(HookDecision::Neutral);

        if ($hasDecided) {
            $this->decision = $this->frameDecision;
            $this->reason = $this->frameReason;
        }

        return $hasDecided;
    }

    /**
     * The answer the walk gave, with its decision, reason and context, and who may read that context.
     */
    public function response(): HookResponse
    {
        $context = implode("\n", $this->context);

        return new HookResponse($this->decision, $this->reason, $context, $this->shellCommand, $this->access);
    }

    /**
     * A stop of any receiver of the frame wins over a deny, and a deny over an allow; the first refusal keeps its reason.
     */
    private function decideFrame(StateResponse $response): void
    {
        $isOutranked = $response->decision->rank() < $this->frameDecision->rank();
        $isRefusedAlready = $response->decision === $this->frameDecision && $this->frameDecision->isRefusal();

        $keepsFrameDecision = $isOutranked || $isRefusedAlready;

        if ($keepsFrameDecision) {
            return;
        }

        $this->frameDecision = $response->decision;
        $this->frameReason = $response->reason;
    }
}
