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
 * What a walk of a stack gathered: the response of its frames together, the context lines, the child states to push, and
 * the commands to send after the commit.
 */
final class WalkResult
{
    /**
     * What the frames respond together.
     */
    public readonly CombinedResponse $combined;

    /**
     * @var list<string>
     */
    public array $context = [];

    /**
     * Whether one of the states holds the agent to talking.
     */
    public bool $isHeld = false;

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

    /**
     * The line that sends an agent to its overview at the start of a session; none when no state gave it.
     *
     * @var list<string>
     */
    private array $startLines = [];

    /**
     * The place of the frame in hand, from the top.
     */
    private int $position = 0;

    /**
     * What the receivers of the frame in hand respond.
     *
     * @var list<StateResponse>
     */
    private array $frameResponses = [];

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
     * The states of the whole stack as the walk left them; none when the walk changed the stack itself.
     *
     * @var Option<list<ActorState>>
     */
    private Option $statesLeft;

    /**
     * Whether the walk changed nothing in the states but their counts.
     */
    private bool $isQuiet = false;

    /**
     * @param  HookDecision  $given  what the call was answered with before; neutral for one that waits for its answer
     */
    public function __construct(HookDecision $given = HookDecision::Neutral)
    {
        $this->statesLeft = new None();
        $this->shellCommand = None::create();
        $this->combined = new CombinedResponse($given);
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

        $this->addAt($this->position, $receiver::class, $yielded);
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
        $this->startedChildren[$this->position][] = $started;

        $this->messages = [...$this->messages, ...$started->entered->messages];
    }

    /**
     * Runs each effect that waited until the whole stack was walked, taking the states and messages it yields.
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
     * Notes that the walk changed nothing in the states but their counts.
     */
    public function noteQuiet(): void
    {
        $this->isQuiet = true;
    }

    /**
     * Whether the walk changed nothing in the states but their counts, so the card of the stack still holds.
     */
    public function isQuiet(): bool
    {
        return $this->isQuiet;
    }

    /**
     * Ends the frame in hand, whose responses go with those of the frames above it.
     */
    public function finishFrame(): void
    {
        $this->combined->addFrame($this->frameResponses);

        $this->frameResponses = [];
        $this->position++;
    }

    /**
     * Whether the states deny the call.
     */
    public function isDenied(): bool
    {
        return $this->combined->isDenied();
    }

    /**
     * Whether the states refuse the call, by denying it or by stopping the turn.
     */
    public function isRefused(): bool
    {
        return $this->combined->isRefusal();
    }

    /**
     * Why the states refuse; none when they let the call through.
     *
     * @return Option<string>
     */
    public function reason(): Option
    {
        return $this->combined->reason();
    }

    /**
     * Whether a state yielded a child or a message, after which the stack can stand differently than it was read.
     */
    public function hasYields(): bool
    {
        return $this->messages !== [] || $this->children !== [] || $this->startedChildren !== [];
    }

    /**
     * The answer the walk gave, with its decision, reason and context. A refused shell tool gets no line to run.
     */
    public function response(): HookResponse
    {
        $decision = $this->combined->decision();
        $reason = $this->combined->reason();
        $shellCommand = $this->shellCommand->filterNot(static fn (): bool => $decision->isRefusal());
        $context = Option::fromValue($this->context)->map(self::joinedLines(...));

        return new HookResponse($decision, $reason, $shellCommand, $context, isHeld: $this->isHeld);
    }

    /**
     * Takes what a rule of the frame in hand says about the tool of the call.
     */
    public function applyRule(ToolRuleData $rule, HookCall $call): void
    {
        $text = $rule->textFor($call);

        match ($rule->type) {
            ToolRuleType::Allow => $this->addResponse(StateResponse::allow()),
            // The walk leaves a rule about the only allowed commands out for a line that keeps to them.
            ToolRuleType::Deny, ToolRuleType::AllowedCommands => $this->addResponse($rule->sharedFor($call)
                ->map(StateResponse::denyTogether(...))
                ->getOrCall(static fn (): StateResponse => StateResponse::deny($text->get()))),
            ToolRuleType::Stop => $this->addResponse(StateResponse::stop($text->get())),
            ToolRuleType::Text => $this->addContext($text->get()),
            // The state finds these out itself; the walk reads a line for its refused commands.
            ToolRuleType::ShellLine, ToolRuleType::StaysInFolder, ToolRuleType::OnlyReads,
            ToolRuleType::FolderPending, ToolRuleType::RefusedCommands => null,
        };
    }

    /**
     * Takes what a receiver of the frame in hand responds.
     */
    public function addResponse(StateResponse $response): void
    {
        $this->frameResponses[] = $response;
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
     * Has the requested shell tool run this line in place of the one requested.
     */
    public function rewriteShellLine(string $command): void
    {
        $this->shellCommand = new Some($command);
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

        $this->deliveries[] = [$this->position, $delivery];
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
