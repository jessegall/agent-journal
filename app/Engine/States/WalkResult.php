<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Contracts\WalkEffect;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Enums\ToolRuleType;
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
     * The line that sends an agent to its overview at the start of a session; none when no state gave it.
     *
     * @var list<string>
     */
    private array $startLines = [];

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
     * Whether a state proved that the requested shell line leaves every file as it is.
     */
    public bool $isReadOnly = false;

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

    /**
     * The reminders for an agent that wants to stop, by their topic.
     *
     * @var array<string, string>
     */
    private array $stopReminders = [];

    /**
     * The states of the whole stack as the walk left them; none when the walk changed the stack itself.
     *
     * @var Option<list<ActorState>>
     */
    private Option $statesLeft;

    public function __construct()
    {
        $this->statesLeft = new None();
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
        if ($yielded instanceof WalkEffect) {
            $yielded->addTo($this, $receiver);

            return;
        }

        $this->addAt($this->reachedFrames, $receiver::class, $yielded);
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

        $this->messages = [...$this->messages, ...$started->entered->messages];
    }

    /**
     * Runs each effect that waited for the walk's answer, taking the states and messages it yields.
     */
    public function settle(): void
    {
        foreach ($this->deliveries as [$position, $delivery]) {
            foreach ($delivery->yieldsAfter($this) as $yielded) {
                $this->addAt($position, OnDelivery::class, $yielded);
            }
        }

        $this->deliveries = [];
    }

    /**
     * Keeps the states of the whole stack, for who needs them after the walk.
     *
     * @param  list<ActorState>  $states  top first
     */
    public function keepStates(array $states): void
    {
        $this->statesLeft = new Some($states);
    }

    /**
     * The states of the whole stack as the walk left them; none when the stack has to be read again.
     *
     * @return Option<list<ActorState>>
     */
    public function statesLeft(): Option
    {
        return $this->statesLeft;
    }

    /**
     * Applies the rules of a frame to the call and ends it: whether they allowed or refused, which ends the walk.
     *
     * @param  list<ToolRuleData>  $rules
     * @param  HookCall  $call
     * @return bool
     */
    public function finishRules(array $rules, HookCall $call): bool
    {
        foreach ($rules as $rule) {
            $this->applyRule($rule, $call);
        }

        return $this->finishFrame();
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
     * Whether a state yielded a child or a message, after which the stack can stand differently than it was read.
     */
    public function hasYields(): bool
    {
        return $this->messages !== [] || $this->children !== [] || $this->startedChildren !== [];
    }

    /**
     * The answer the walk gave, with its decision, reason and context.
     */
    public function response(): HookResponse
    {
        $context = Option::fromValue($this->context)->map(self::joinedLines(...));

        return new HookResponse(
            $this->decision,
            $this->reason,
            $this->shellCommand,
            $context,
            isReadOnly: $this->isReadOnly,
        );
    }

    /**
     * Takes what a rule of the frame in hand says about the tool of the call; one that leaves it to the states says
     * nothing here.
     */
    public function applyRule(ToolRuleData $rule, HookCall $call): void
    {
        $text = $rule->textFor($call);

        match ($rule->type) {
            ToolRuleType::Allow => $this->decideFrame(StateResponse::allow()),
            ToolRuleType::Deny => $this->decideFrame(StateResponse::deny($text->get())),
            ToolRuleType::Stop => $this->decideFrame(StateResponse::stop($text->get())),
            ToolRuleType::Text => $this->addContext($text->get()),
            ToolRuleType::ShellLine, ToolRuleType::LeaveToStates => null,
        };
    }

    /**
     * A stop of any receiver of the frame wins over a deny, and a deny over an allow; the first refusal keeps its reason.
     */
    public function decideFrame(StateResponse $response): void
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
     * Whether an earlier state of the frame gave the same refusal.
     */
    private function isRefusedAlready(StateResponse $response): bool
    {
        return $response->decision === $this->frameDecision && $this->frameDecision->isRefusal();
    }

    /**
     * Takes the line an agent reads at the start of a session.
     */
    public function addStartLine(string $line): void
    {
        $this->startLines = [$line];

        $this->context[] = $line;
    }

    /**
     * Leaves only the line that sends the agent to its overview, and gives back the lines that were left out.
     *
     * @return list<string>
     */
    public function keepStartLine(): array
    {
        $leftOut = array_values(array_diff($this->context, $this->startLines));

        $this->context = $this->startLines;

        return $leftOut;
    }

    /**
     * Takes a line for the driver to read with the hook's answer.
     */
    public function addContext(string $line): void
    {
        $this->context[] = $line;
    }

    /**
     * Keeps the reminder, unless there is one of its topic already.
     */
    public function addStopReminder(StopReminder $reminder): void
    {
        $this->stopReminders[$reminder->topic] ??= $reminder->text;
    }

    /**
     * Whether a state reminded the agent of work it has left.
     */
    public function hasStopReminders(): bool
    {
        return $this->stopReminders !== [];
    }

    /**
     * Refuses the stop with every reminder of the walk in one text.
     */
    public function refuseStopWithReminders(): void
    {
        if (! $this->hasStopReminders()) {
            return;
        }

        $response = StateResponse::refuseStop(implode("\n", $this->stopReminders));

        $this->decision = $response->decision;
        $this->reason = $response->reason;
        $this->winner = new Some($response);
    }

    /**
     * Has the requested shell tool run this line in place of the one requested.
     */
    public function rewriteShellLine(string $command): void
    {
        $this->shellCommand = new Some($command);
    }

    /**
     * Notes that the requested shell line leaves every file as it is.
     */
    public function noteReadOnly(): void
    {
        $this->isReadOnly = true;
    }

    /**
     * Takes the child a state yielded to start with the hook call; a behavior never pushes a state.
     */
    public function addPendingChild(StateReceiver $receiver, StartWithHook $start): void
    {
        self::assertState($receiver, StartWithHook::class);

        $this->pendingChildren[] = $start->child;
    }

    /**
     * Takes the effect a state yielded with the place of its frame; a behavior never yields one.
     */
    public function addDelivery(StateReceiver $receiver, OnDelivery $delivery): void
    {
        self::assertState($receiver, OnDelivery::class);

        $this->deliveries[] = [$this->reachedFrames, $delivery];
    }

    /**
     * Refuses a yield of the type from a behavior.
     *
     * @param  StateReceiver  $receiver
     * @param  class-string  $yieldType
     */
    private static function assertState(StateReceiver $receiver, string $yieldType): void
    {
        if ($receiver instanceof Behaviour) {
            throw StateRefused::strangeYield($receiver::class, $yieldType);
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
