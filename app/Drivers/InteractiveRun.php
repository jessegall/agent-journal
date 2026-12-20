<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Exceptions\HookTokenMissing;
use App\Drivers\Exceptions\PromptRefused;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Contracts\DriverListener;
use App\Engine\Drivers\Contracts\HookLog;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\Contracts\TerminalConnection;
use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\Enums\PromptOutcome;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use App\Engine\States\Enums\HookType;
use Override;

/**
 * A session held in the provider's own driver running in a terminal: the first prompt is the driver's last
 * argument, later prompts are typed while the driver is idle, and the run's Stop hook call ends each turn with the
 * driver's closing words. The driver's exit before the Stop hook fails the turn.
 */
abstract class InteractiveRun implements RunningDriver
{
    use HasSessionId;

    /**
     * The enter.
     */
    private const string ENTER = "\r";

    /**
     * How long the run waits for the driver to paint before it looks at the hook calls again, and how long the
     * driver must stay quiet before the run takes it to have taken a typed prompt in.
     */
    private const float QUIET_SECONDS = 0.5;

    /**
     * The most reads a run waits for a driver to go quiet.
     */
    private const int QUIET_READ_LIMIT = 20;

    /**
     * @var Option<TerminalConnection>
     */
    private Option $terminal;

    private bool $isBusy = false;

    private bool $hasEnded = false;

    private int $lastCallNumber = 0;

    public function __construct(
        private readonly DriverLauncher $launcher,
        private readonly HookLog $hookLog,
        protected readonly DriverStartOptions $start,
        private readonly DriverListener $events,
    ) {
        $this->sessionId = $start->resumedSessionId;
        $this->terminal = None::create();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function send(string $prompt, PromptDelivery $delivery): void
    {
        if ($this->isBusy) {
            throw PromptRefused::whileBusy(static::class);
        }

        $token = $this->start->hookToken()->getOrThrow(HookTokenMissing::in(static::class));

        $this->isBusy = true;

        $delivery->transfer(function () use ($prompt): PromptOutcome {
            $this->handOver($prompt);

            return PromptOutcome::Taken;
        });

        $this->readTurn($this->terminal->get(), $token);

        $this->isBusy = false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function stop(): void
    {
        if ($this->hasEnded) {
            return;
        }

        $this->hasEnded = true;

        $this->closeTerminal();
    }

    /**
     * The provider's driver, such as claude.
     */
    abstract protected function executable(): string;

    /**
     * The driver's arguments, ending with the prompt: those of a new session, or of one resuming the session.
     *
     * @param  string  $prompt
     * @return list<string>
     */
    abstract protected function argumentsFor(string $prompt): array;

    /**
     * Types the prompt into the open terminal, or starts the driver with it when none is open yet.
     */
    private function sendPrompt(string $prompt): TerminalConnection
    {
        if ($this->terminal->isDefined()) {
            return $this->typePrompt($this->terminal->get(), $prompt);
        }

        return $this->startWith($prompt);
    }

    /**
     * Starts the driver in a terminal with the prompt as its argument.
     */
    private function startWith(string $prompt): TerminalConnection
    {
        $executable = $this->start->processStart($this->executable(), $this->argumentsFor($prompt));

        return $this->launcher->startTerminal($executable);
    }

    /**
     * Types the prompt into the idle driver, waits until the driver has taken the text in, then types Enter.
     */
    private function typePrompt(TerminalConnection $terminal, string $prompt): TerminalConnection
    {
        $terminal->type($prompt);

        $this->waitUntilQuiet($terminal);

        $terminal->type(self::ENTER);

        return $terminal;
    }

    /**
     * Reads the terminal until it paints nothing for a moment, or the driver exits.
     */
    private function waitUntilQuiet(TerminalConnection $terminal): void
    {
        for ($read = 0; $read < self::QUIET_READ_LIMIT; $read++) {
            if ($terminal->readScreen(self::QUIET_SECONDS)->isQuiet()) {
                return;
            }
        }
    }

    /**
     * Drains the terminal and reads the run's hook calls until a Stop hook the
     * journal let through ends the turn, or the driver exits.
     */
    private function readTurn(TerminalConnection $terminal, string $token): void
    {
        do {
            $screen = $terminal->readScreen(self::QUIET_SECONDS);

            foreach ($this->hookLog->callsAfter($token, $this->lastCallNumber) as $call) {
                $this->lastCallNumber = $call->number;

                $this->learnSessionFrom($call);

                if ($this->isTurnOver($call, $terminal, $token)) {
                    $this->completeTurn($call);

                    return;
                }
            }
        } while ($screen->isOpen);

        $this->failTurn();
    }

    /**
     * Whether the call is a Stop hook the journal let through, which ends the turn.
     */
    private function isTurnOver(DriverRunHookCallResource $call, TerminalConnection $terminal, string $token): bool
    {
        return $this->isStop($call) && ! $this->wasRefused($call, $terminal, $token);
    }

    /**
     * Whether the call is a Stop hook.
     */
    private function isStop(DriverRunHookCallResource $call): bool
    {
        return $call->event === HookType::StopRequested->value;
    }

    /**
     * Whether the journal refused the stop, so the driver works on. The refusal is recorded just after the call, so
     * the call is read once more after a moment.
     */
    private function wasRefused(DriverRunHookCallResource $stop, TerminalConnection $terminal, string $token): bool
    {
        $terminal->readScreen(self::QUIET_SECONDS);

        $calls = $this->hookLog->callsAfter($token, $stop->number - 1);

        return array_any($calls, static fn (DriverRunHookCallResource $call): bool => $call->number === $stop->number
            && $call->refusal->isDefined());
    }

    /**
     * Takes the provider's session id from a call when the run has none yet.
     */
    private function learnSessionFrom(DriverRunHookCallResource $call): void
    {
        if ($this->sessionId->isDefined()) {
            return;
        }

        $this->sessionId = $call->providerSessionId();
    }

    /**
     * Ends the turn with the driver's closing words, or fails it when the Stop hook carries none.
     */
    private function completeTurn(DriverRunHookCallResource $stop): void
    {
        if ($stop->closingWords()->isEmpty()) {
            $this->emitOutput(DriverOutputType::TurnFailed);

            return;
        }

        $words = $stop->closingWords();

        $this->emitOutput(DriverOutputType::Text, $words);
        $this->emitOutput(DriverOutputType::TurnCompleted, $words);
    }

    /**
     * Fails the turn because the driver exited before its Stop hook.
     */
    private function failTurn(): void
    {
        $this->closeTerminal();

        $this->emitOutput(DriverOutputType::TurnFailed);
    }

    /**
     * Closes the driver's terminal when there is one.
     */
    private function closeTerminal(): void
    {
        $this->terminal->forAll(static fn (TerminalConnection $terminal) => $terminal->close());

        $this->terminal = None::create();
    }

    /**
     * Passes one piece of the driver's output on to the run's listener.
     *
     * @param  DriverOutputType  $type
     * @param  Option<string>  $text  none for a turn that ended without a word
     * @return void
     */
    private function emitOutput(DriverOutputType $type, Option $text = new None()): void
    {
        $this->events->output(new DriverOutput($type, $text));
    }

    /**
     * Hands the prompt to the driver: the start of a new terminal with the prompt, or the prompt typed into the one
     * that runs, ending with Enter.
     */
    private function handOver(string $prompt): void
    {
        $this->terminal = new Some($this->sendPrompt($prompt));
    }
}
