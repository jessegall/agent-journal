<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Exceptions\StateRefused;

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
     * The states each frame yielded, by the frame's place from the top.
     *
     * @var array<int, list<ActorState>>
     */
    public array $children = [];

    /**
     * The children a frame started with the hook call, each entered and given the call, by the frame's place from the top.
     *
     * @var array<int, list<StartedChild>>
     */
    public array $startedChildren = [];

    /**
     * The answer that decided the walk; none while no state allowed or refused.
     *
     * @var Option<StateResponse>
     */
    public Option $winner;

    /**
     * The line the requested shell tool runs in place of the one requested, when a state rewrote it.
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
     * The answer that decided the frame in hand; none while no receiver allowed or refused.
     *
     * @var Option<StateResponse>
     */
    private Option $frameWinner;

    /**
     * The children the frame in hand yielded to start with the hook call, until the walk starts them.
     *
     * @var list<ActorState>
     */
    private array $pendingChildren = [];

    /**
     * The effects that hold only when their answer is chosen, each with the place of the frame that yielded it.
     *
     * @var list<array{0: int, 1: OnDelivery}>
     */
    private array $deliveries = [];

    /**
     * @var Option<string>
     */
    private Option $frameReason;

    public function __construct()
    {
        $this->reason = None::create();
        $this->frameReason = None::create();
        $this->shellCommand = None::create();
        $this->winner = new None();
        $this->frameWinner = new None();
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
            $yielded instanceof StartWithHook => $this->pendingChildren[] = $this->stateOwnedChild($receiver, $yielded),
            $yielded instanceof OnDelivery => $this->deliveries[] = $this->stateOwnedDelivery($receiver, $yielded),
            default => $this->addAt($this->reachedFrames, $receiver::class, $yielded),
        };
    }

    /**
     * Takes the children the frame in hand yielded to start with the hook call, so the walk starts each once.
     *
     * @return list<ActorState>
     */
    public function takePendingChildren(): array
    {
        $children = $this->pendingChildren;

        $this->pendingChildren = [];

        return $children;
    }

    /**
     * Keeps a child the frame in hand started with the hook call, with what entering it yielded.
     */
    public function addStartedChild(StartedChild $started): void
    {
        $this->startedChildren[$this->reachedFrames][] = $started;

        $this->messages = [
            ...$this->messages,
            ...$started->entered->messages,
        ];
    }

    /**
     * Runs the effects whose answer the walk chose, taking the states and messages they yield; drops the others.
     */
    public function settle(): void
    {
        foreach ($this->deliveries as [$position, $delivery]) {
            if ($delivery->isSelectedBy($this)) {
                $this->addDelivered($position, $delivery);
            }
        }

        $this->deliveries = [];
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
            $this->winner = $this->frameWinner;
        }

        return $hasDecided;
    }

    /**
     * The answer the walk gave, with its decision, reason and context.
     */
    public function response(): HookResponse
    {
        $context = Option::fromValue($this->context)->map(self::joinedLines(...));

        return new HookResponse($this->decision, $this->reason, $this->shellCommand, $context);
    }

    /**
     * A stop of any receiver of the frame wins over a deny, and a deny over an allow; the first refusal keeps its reason.
     */
    private function decideFrame(StateResponse $response): void
    {
        $isOutranked = $response->decision->rank() < $this->frameDecision->rank();

        $keepsFrameDecision = $isOutranked || $this->isRefusedAlready($response);

        if ($keepsFrameDecision) {
            return;
        }

        $this->frameDecision = $response->decision;
        $this->frameReason = $response->reason;
        $this->frameWinner = new Some($response);
    }

    /**
     * Whether it is refused already.
     */
    private function isRefusedAlready(StateResponse $response): bool
    {
        return $response->decision === $this->frameDecision && $this->frameDecision->isRefusal();
    }

    /**
     * The child a state yielded to start with the hook call; a behavior never pushes a state.
     */
    private function stateOwnedChild(StateReceiver $receiver, StartWithHook $start): ActorState
    {
        if ($receiver instanceof Behaviour) {
            throw StateRefused::strangeYield($receiver::class, StartWithHook::class);
        }

        return $start->child;
    }

    /**
     * The effect a state yielded with the place of its frame; a behavior never yields one.
     *
     * @param  StateReceiver  $receiver
     * @param  OnDelivery  $delivery
     * @return array{0: int, 1: OnDelivery}
     */
    private function stateOwnedDelivery(StateReceiver $receiver, OnDelivery $delivery): array
    {
        if ($receiver instanceof Behaviour) {
            throw StateRefused::strangeYield($receiver::class, OnDelivery::class);
        }

        return [
            $this->reachedFrames,
            $delivery,
        ];
    }

    /**
     * Runs a chosen effect and takes what it yields as if the frame that yielded it had.
     */
    private function addDelivered(int $position, OnDelivery $delivery): void
    {
        foreach (($delivery->commit)() as $yielded) {
            $this->addAt($position, OnDelivery::class, $yielded);
        }
    }

    /**
     * Takes a state as a child of the frame at the place, and a message as a message; refuses anything else.
     */
    private function addAt(int $position, string $source, mixed $yielded): void
    {
        match (true) {
            $yielded instanceof ActorState => $this->children[$position][] = $yielded,
            $yielded instanceof BusMessage, $yielded instanceof AtomicCommandBatch => $this->messages[] = $yielded,
            default => throw StateRefused::strangeYield($source, get_debug_type($yielded)),
        };
    }

    /**
     * The context lines as one text, a line each.
     *
     * @param  list<string>  $lines
     * @return string
     */
    private static function joinedLines(array $lines): string
    {
        return implode("\n", $lines);
    }
}
