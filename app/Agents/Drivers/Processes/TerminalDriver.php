<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Processes;

use App\Agents\Drivers\Commands\NotifyEntryReplayed\NotifyEntryReplayedCommand;
use App\Agents\Drivers\Commands\NotifyRequestProgress\NotifyRequestProgressCommand;
use App\Agents\Drivers\Commands\NotifyRuntimeActivity\NotifyRuntimeActivityCommand;
use App\Agents\Drivers\Contracts\ProcessDriver;
use App\Agents\Drivers\Enums\DeliveryStage;
use App\Agents\Drivers\Enums\DriverOperation;
use App\Agents\Drivers\Enums\PauseReason;
use App\Agents\Drivers\Enums\RequestOutcome;
use App\Agents\Drivers\Enums\RequestProgress;
use App\Agents\Drivers\Setup\DriverProfile;
use App\Agents\Drivers\Setup\DriverProfileRegistry;
use App\Agents\Values\DriverLimits;
use App\Hosts\Commands\CloseHostPrivateEntry\CloseHostPrivateEntryCommand;
use App\Hosts\Commands\ForwardUserKeys\ForwardUserKeysCommand;
use App\Hosts\Commands\OpenHostPrivateEntry\OpenHostPrivateEntryCommand;
use App\Hosts\Commands\ResizeHostProcess\ResizeHostProcessCommand;
use App\Hosts\Commands\SendHostKeys\SendHostKeysCommand;
use App\Hosts\Commands\StopHostProcess\StopHostProcessCommand;
use App\Hosts\Commands\TakeHostProcessSnapshot\TakeHostProcessSnapshotCommand;
use App\Hosts\Commands\WriteHostPrivateValue\WriteHostPrivateValueCommand;
use App\Hosts\Enums\HostInstructionStatus;
use App\Hosts\Protocol\HostInstructionType;
use App\Hosts\Protocol\Payloads\HostFramePayload;
use App\Messages\Data\DraftChoiceMessageData;
use App\Messages\Data\PrivateInputMessageData;
use App\Messages\Data\TerminalInputMessageData;
use App\Models\Agents\AgentRuntime;
use App\Models\Hosts\HostInstruction;
use App\Models\Hosts\HostProcess;
use App\Navigation\Commands\MarkMenuEntryStale\MarkMenuEntryStaleCommand;
use App\Navigation\Commands\RaiseNavigation\RaiseNavigationCommand;
use App\Navigation\Enums\NavigationKey;
use App\Navigation\Enums\NavigationRaiseOutcome;
use App\Navigation\Enums\NavigationReason;
use App\Navigation\NavigationRaiseAnswer;
use App\Processes\Enums\RuntimeActivity;
use App\Support\Command;
use App\Terminals\Enums\TerminalDraftChoice;
use App\Terminals\Enums\TerminalInputType;
use App\Terminals\KeyScripts\KeyMove;
use App\Terminals\KeyScripts\KeyScript;
use App\Terminals\KeyScripts\KeyScriptCatalogue;
use App\Terminals\KeyScripts\KeyScriptRun;
use App\Terminals\KeyScripts\KeyScriptRunner;
use App\Terminals\KeyScripts\KeyStep;
use App\Terminals\KeyScripts\ScreenExpectation;
use App\Terminals\Screens\Enums\KeyMoveType;
use App\Terminals\Screens\Enums\ScreenType;
use App\Terminals\Screens\RowRange;
use App\Terminals\Screens\ScreenClassifier;
use App\Terminals\Screens\ScreenDigest;
use App\Terminals\Screens\ScreenHolds;
use App\Terminals\Screens\ScreenLayout;
use App\Terminals\Screens\ScreenReading;
use App\Values\ClaimedRequest;
use App\Values\DriverActions;
use App\Values\FeedEntry;
use App\Values\HostInstructionSource;
use App\Values\LibraryEntryAnswer;
use App\Values\NavigationRound;
use App\Values\NavigationRoundReport;
use App\Values\NavigationScreen;
use App\Values\NavigationUncertainty;
use App\Values\ScriptParameter;
use App\Values\TurnEnd;

/**
 * Drives an agent's terminal from the frames its host streams: once the composer holds still it pastes each prompt and
 * presses Enter when the echo shows, never typing over a draft; a menu holds the runtime unless recorded keys answer
 * it. Model and effort changes run key scripts, an interrupt presses Escape and a stop ends the process.
 */
final class TerminalDriver implements ProcessDriver
{
    /**
     * The line kill that empties the composer's line in the drivers the journal runs.
     */
    private const string CLEAR_LINE = "\x15";

    /**
     * Why a navigation round did nothing: its screen changed since the main agent saw it, or a key of it failed.
     */
    private const string SCREEN_CHANGED = 'screen_changed';

    private const string ROUND_FAILED = 'round_failed';

    private const string PASTE_STEP = 'paste';

    /**
     * The step of each Enter for a pasted prompt, numbered after it.
     */
    private const string ENTER_STEP = 'enter-';

    /**
     * How long the echo of a paste must hold still before its Enter, so the Enter never lands in the paste's read.
     */
    private const int ECHO_QUIET_MS = 150;

    /**
     * The control characters a pasted prompt never carries; a newline and a tab stay text inside the paste.
     */
    private const string CONTROL_CHARACTERS = '/[\x00-\x08\x0b-\x1f\x7f]/';

    /**
     * The profile of the driver the terminal runs, Claude Code or Codex, by its runtime's driver.
     */
    private readonly DriverProfile $profile;

    private readonly ScreenLayout $layout;

    private readonly KeyScriptCatalogue $catalogue;

    private HostFramePayload|null $frame = null;

    private int|null $firstCaptured = null;

    private bool $hasBeenReady = false;

    /**
     * Whether a browser writer holds the composer: nothing of the journal is typed until it lets go.
     */
    private bool $isTaken = false;

    private PauseReason $hold = PauseReason::None;

    /**
     * The prompts and changes that wait for an idle, ready composer, in the order they were claimed.
     *
     * @var list<ClaimedRequest>
     */
    private array $waiting = [];

    private ClaimedRequest|null $delivery = null;

    private bool $awaitsRecoveredEcho = false;

    private DeliveryStage $stage = DeliveryStage::Pasted;

    /**
     * The composer's rows as the stage's key found them, none before the first key, and when that key went, by the
     * host's clock.
     */
    private string|null $stageRows = null;

    private int|null $stageAt = null;

    private int $enters = 0;

    /**
     * Whether an Enter of the delivery went in: a later one the host refuses then leaves no paste behind.
     */
    private bool $isEnterWritten = false;

    private int $keyInstructions = 0;

    private ClaimedRequest|null $turn = null;

    private int $turnBegan = 0;

    private bool $hasComposerLeft = false;

    private KeyScriptRun|null $script = null;

    private ClaimedRequest|null $scriptRequest = null;

    /**
     * The named key script that stalled and raised navigation, and the library entry replayed in its place.
     */
    private ClaimedRequest|null $stalled = null;

    private LibraryEntryAnswer|null $replaying = null;

    /**
     * @var list<string>
     */
    private array $refused = [];

    /**
     * The interrupts claimed while a turn ran, by request id and attempt; each settles when the turn ends.
     *
     * @var array<string, int>
     */
    private array $interrupts = [];

    /**
     * The Escapes pressed for each interrupt, by request id; one the host refused, as the screen moved before it came,
     * is pressed again on the next frame.
     *
     * @var array<string, int>
     */
    private array $escapesPressed = [];

    /**
     * The interrupts whose last Escape the host refused, by request id.
     *
     * @var array<string, true>
     */
    private array $escapesRefused = [];

    private readonly AgentRuntime $runtime;

    public function __construct(
        private readonly HostProcess $process,
        private readonly int $generation,
        DriverProfileRegistry $profiles,
        private readonly ScreenClassifier $classifier,
        private readonly ScreenHolds $holds,
        private readonly KeyScriptRunner $scripts,
        private readonly ScreenDigest $fingerprints,
        private readonly DriverLimits $limits,
    ) {
        $this->runtime = AgentRuntime::query()->findOrFail($process->agent_runtime_id);
        $this->profile = $profiles->of($this->runtime);
        $this->layout = $this->profile->layout();
        $this->catalogue = new KeyScriptCatalogue($this->profile->keyScripts());
    }

    /**
     * A worker that takes over looks for the echo of a paste already ordered for the current attempt.
     */
    public function resume(array $flight, array $ordered): DriverActions
    {
        foreach ($flight as $request) {
            if ($request->operation !== DriverOperation::Deliver || $request->progress !== RequestProgress::Staged) {
                continue;
            }

            $claim = $request->claimed($this->runtime, null, false);
            $last = $this->lastDeliveryKey($claim, $ordered);

            if ($last?->step === self::PASTE_STEP) {
                $this->delivery = $claim;
                $this->awaitsRecoveredEcho = true;

                break;
            }
        }

        return DriverActions::of($this->snapshot());
    }

    /** @param list<HostInstruction> $ordered */
    private function lastDeliveryKey(ClaimedRequest $claim, array $ordered): HostInstruction|null
    {
        return array_find(
            array_reverse($ordered),
            fn (HostInstruction $instruction) => $instruction->type === HostInstructionType::WriteKeys
                && $instruction->host_process_id === $this->process->id
                && $instruction->driver_request_id === $claim->requestId
                && $instruction->step !== null
                && $this->sourceOf($claim, $instruction->step)->idempotencyKey() === $instruction->idempotency_key,
        );
    }

    public function onOutput(FeedEntry $entry): DriverActions
    {
        if ($entry->frame === null) {
            return DriverActions::none();
        }

        $this->frame = $entry->frame;
        $this->firstCaptured ??= $entry->frame->captured;

        return $this->onFrame($entry->frame);
    }

    public function onRequest(ClaimedRequest $request): DriverActions
    {
        return match (DriverOperation::tryFrom($request->operation)) {
            DriverOperation::Deliver,
            DriverOperation::RequestTurn,
            DriverOperation::ChangeModel,
            DriverOperation::ChangeEffort,
            DriverOperation::KeyScript => $this->stage($request),
            DriverOperation::Interrupt => $this->interrupt($request),
            DriverOperation::OpenPrivateEntry => DriverActions::of(
                new OpenHostPrivateEntryCommand($this->process->id, $this->sourceOf($request, 'open-private')),
            ),
            DriverOperation::PrivateInput => $this->writePrivate($request),
            DriverOperation::CancelPrivateEntry => DriverActions::of(
                new CloseHostPrivateEntryCommand($this->process->id, $this->sourceOf($request, 'close-private')),
            ),
            DriverOperation::TakeControl => $this->hold($request, true),
            DriverOperation::CancelTake, DriverOperation::ReleaseControl => $this->hold($request, false),
            DriverOperation::TerminalInput => $this->userInput($request),
            DriverOperation::Navigate => $this->navigate($request),
            DriverOperation::DraftChoice => $this->draftChoice($request),
            DriverOperation::Stop => DriverActions::of(
                $this->activity(RuntimeActivity::Stopping, $this->hold),
                new StopHostProcessCommand(
                    $this->process->id,
                    $this->limits->stopGraceMs,
                    $this->limits->stopForceMs,
                    $this->sourceOf($request, 'stop'),
                ),
            ),
            default => DriverActions::none(),
        };
    }

    /**
     * A key the host refused because the rows it was read on moved goes again from a fresh snapshot: the stage it
     * was for is read anew on the next frame.
     */
    public function onAnswer(HostInstruction $instruction): DriverActions
    {
        $isKeys = $instruction->type === HostInstructionType::WriteKeys;
        $isEnter = $isKeys && $instruction->step !== null && str_starts_with($instruction->step, self::ENTER_STEP);

        $isOwnEnter = $isEnter && in_array(
            $instruction->driver_request_id,
            [$this->delivery?->requestId, $this->turn?->requestId],
            true,
        );

        if ($isOwnEnter && $instruction->status === HostInstructionStatus::Done) {
            $this->isEnterWritten = true;
        }

        if (! $isKeys || $instruction->status !== HostInstructionStatus::Refused) {
            return DriverActions::none();
        }

        if ($instruction->driver_request_id !== null && isset($this->interrupts[$instruction->driver_request_id])) {
            $this->escapesRefused[$instruction->driver_request_id] = true;
        }

        $recovery = DriverActions::none();
        $snapshot = DriverActions::of($this->snapshot());

        // An earlier Enter went in, so the prompt was taken: the frames that follow show its turn start and end.
        if ($isOwnEnter && $this->isEnterWritten) {
            return $snapshot;
        }

        // A redraw may have read as the turn's start before the refusal came: the turn was never sent.
        if ($isEnter && $this->turn !== null && $instruction->driver_request_id === $this->turn->requestId) {
            $this->delivery = $this->turn;
            $this->turn = null;
        }

        if ($this->delivery !== null && $instruction->driver_request_id === $this->delivery->requestId) {
            // A refused Enter leaves the paste in the composer: its echo is looked for again, then Enter goes anew.
            if ($isEnter && $this->enters <= $this->limits->unsentEnters) {
                $this->stage = DeliveryStage::Pasted;
                $this->stageAt = null;
                $this->awaitsRecoveredEcho = true;
            } elseif ($this->awaitsRecoveredEcho || $isEnter) {
                $recovery = $this->uncertain($this->delivery);
            } else {
                $this->waiting = [
                    $this->delivery,
                    ...$this->waiting,
                ];

                $this->delivery = null;
            }
        }

        return $recovery->then($snapshot);
    }

    /**
     * The journal answered a raise of navigation with a library entry: it replays in place of the stalled script.
     *
     * @param  Command<mixed>  $command
     */
    public function onAnswered(Command $command, mixed $answer): DriverActions
    {
        $isEntry = $answer instanceof NavigationRaiseAnswer && $answer->answer === NavigationRaiseOutcome::Entry;

        if (! $command instanceof RaiseNavigationCommand || ! $isEntry || $answer->entry === null) {
            return DriverActions::none();
        }

        if ($this->stalled === null || $this->frame === null) {
            return DriverActions::none();
        }

        $entry = $answer->entry;
        $steps = [];

        foreach ($entry->steps as $index => $step) {
            $keys = $step->key === null ? '' : NavigationKey::from($step->key)->bytes();
            $steps[] = KeyStep::ofEntry($index, $step->digest, $step->choose, $keys);
        }

        if ($entry->proof !== '') {
            $steps[] = KeyStep::evidence('see the entry proven', $entry->proof);
        }

        $build = $this->profile->build();
        $script = new KeyScript("entry {$entry->id}", $this->profile->family(), $build, [], $steps);
        $this->script = new KeyScriptRun($script, ScriptParameter::byName($this->stalled->scriptParameters));
        $this->scriptRequest = $this->stalled;
        $this->replaying = $entry;

        return $this->scripted($this->script, $this->frame);
    }

    public function onExit(): DriverActions
    {
        $end = new TurnEnd(exitCode: $this->process->refresh()->exit_code);

        $open = array_filter([$this->turn, $this->delivery, $this->scriptRequest]);

        $reports = array_map(
            fn (ClaimedRequest $request) => $this->endReport($request->requestId, $request->attempt, $end),
            $open,
        );

        foreach ($this->interrupts as $requestId => $attempt) {
            $reports[] = $this->endReport($requestId, $attempt, $end);
        }

        return DriverActions::of(...array_values($reports));
    }

    private function onFrame(HostFramePayload $frame): DriverActions
    {
        if ($frame->isRedacted) {
            return DriverActions::none();
        }

        $reading = $this->classifier->readingOf($this->layout, $frame);

        return $this->escapesAgain($frame)->then(match (true) {
            $this->delivery !== null => $this->delivered($this->delivery, $frame),
            $this->script !== null => $this->scripted($this->script, $frame),
            $this->turn !== null => $this->turnEnded($this->turn, $reading, $frame),
            default => $this->idle($reading, $frame),
        });
    }

    /**
     * Presses Escape again for each interrupt whose last one the host refused, while its turn still runs.
     */
    private function escapesAgain(HostFramePayload $frame): DriverActions
    {
        $refused = $this->turn === null ? [] : array_keys($this->escapesRefused);
        $this->escapesRefused = [];

        $presses = array_map(
            fn (string $requestId) => $this->escape($requestId, $this->interrupts[$requestId], $frame),
            $refused,
        );

        return DriverActions::of(...$presses);
    }

    /**
     * Escape for the interrupt, guarded on the composer, which holds still while the turn above it moves, or on the
     * whole screen; each press is its own step, so one the host refused is not answered again in its place.
     */
    private function escape(string $requestId, int $attempt, HostFramePayload $frame): SendHostKeysCommand
    {
        $pressed = ($this->escapesPressed[$requestId] ?? 0) + 1;
        $this->escapesPressed[$requestId] = $pressed;
        $guarded = $this->layout->composer->rowsOf($frame) ?? new RowRange(0, count($frame->rows));
        $step = $pressed === 1 ? 'interrupt' : "interrupt-{$pressed}";
        $source = HostInstructionSource::forStep($requestId, $step, $attempt, $this->generation);

        return $this->keys(NavigationKey::Esc->bytes(), $guarded, $frame, $source);
    }

    private function stage(ClaimedRequest $request): DriverActions
    {
        $this->waiting[] = $request;
        $staged = DriverActions::of($this->progress($request, RequestProgress::Staged));

        if ($this->frame === null) {
            return $staged;
        }

        return $staged->then($this->onFrame($this->frame));
    }

    /**
     * An interrupt presses Escape during a turn and holds the runtime interrupted; with no turn running it is done.
     */
    private function interrupt(ClaimedRequest $request): DriverActions
    {
        if ($this->turn === null || $this->frame === null) {
            return DriverActions::of($this->progress($request, RequestProgress::Applied));
        }

        $this->interrupts[$request->requestId] = $request->attempt;

        return DriverActions::of(
            $this->escape($request->requestId, $request->attempt, $this->frame),
            $this->activity(RuntimeActivity::Interrupting, PauseReason::Interrupted),
        );
    }

    /**
     * A browser writer takes the composer or lets it go; while it holds it, no prompt of the journal goes in.
     */
    private function hold(ClaimedRequest $request, bool $isTaken): DriverActions
    {
        $this->isTaken = $isTaken;

        return DriverActions::of($this->progress($request, RequestProgress::Applied));
    }

    /**
     * What a browser writer typed goes to the process as the user's own keys: text, a bracketed paste, a named key,
     * each with Enter when asked, or a new size of the terminal.
     */
    private function userInput(ClaimedRequest $request): DriverActions
    {
        $input = $request->messageAs(TerminalInputMessageData::class);
        $source = $this->sourceOf($request, 'input');
        $enter = $input->shouldEnter ? NavigationKey::Enter->bytes() : '';
        $applied = $this->progress($request, RequestProgress::Applied);

        if ($input->type === TerminalInputType::Resize) {
            $resize = new ResizeHostProcessCommand($this->process->id, $input->columns, $input->rows, $source);

            return DriverActions::of($resize, $applied);
        }

        $bytes = match ($input->type) {
            TerminalInputType::Key => $input->key?->bytes() ?? '',
            TerminalInputType::Paste => KeyScript::PASTE_START.$input->text.KeyScript::PASTE_END.$enter,
            default => $input->text.$enter,
        };

        return DriverActions::of(new ForwardUserKeysCommand($this->process->id, $bytes, $source), $applied);
    }

    /**
     * The writer's choice for the draft in the composer: send it, clear the line so the journal's prompt can go in,
     * or cancel the prompts that wait behind it.
     */
    private function draftChoice(ClaimedRequest $request): DriverActions
    {
        $draft = $request->messageAs(DraftChoiceMessageData::class);
        $source = $this->sourceOf($request, 'draft');
        $applied = $this->progress($request, RequestProgress::Applied);

        return match ($draft->choice) {
            TerminalDraftChoice::Send => DriverActions::of(
                new ForwardUserKeysCommand($this->process->id, NavigationKey::Enter->bytes(), $source),
                $applied,
            ),
            TerminalDraftChoice::SaveAndClear => DriverActions::of(
                new ForwardUserKeysCommand($this->process->id, self::CLEAR_LINE, $source),
                $applied,
            ),
            TerminalDraftChoice::CancelPendingWork => $this->cancelWaiting()->then(DriverActions::of($applied)),
        };
    }

    private function cancelWaiting(): DriverActions
    {
        $cancelled = array_map(
            fn (ClaimedRequest $waiting) => $this->progress($waiting, RequestProgress::Cancelled),
            $this->waiting,
        );

        $this->waiting = [];

        return DriverActions::of(...$cancelled);
    }

    /**
     * A private value goes in by its submission alone, which the host pulls once, and the entry closes after it.
     */
    private function writePrivate(ClaimedRequest $request): DriverActions
    {
        $private = $request->messageAs(PrivateInputMessageData::class);
        $submission = $private->submissionId;
        $source = $this->sourceOf($request, 'write-private');

        return DriverActions::of(
            new WriteHostPrivateValueCommand($this->process->id, $submission, $source),
            new CloseHostPrivateEntryCommand($this->process->id, $this->sourceOf($request, 'close-private')),
        );
    }

    /**
     * An idle screen: a ready composer takes the next waiting request; a still menu is answered with its recorded
     * keys or holds the runtime for its reason; a start that is not ready within its wait ends.
     */
    private function idle(ScreenReading $reading, HostFramePayload $frame): DriverActions
    {
        $waited = $frame->captured - (int) $this->firstCaptured;
        $isOverdue = ! $this->hasBeenReady && $waited > $this->limits->readyWaitMs;

        if (! $reading->isStill) {
            if ($isOverdue) {
                return $this->stuck();
            }

            return DriverActions::none();
        }

        if ($reading->type === ScreenType::PromptReady) {
            return $this->ready($frame);
        }

        $hold = $this->holds->holdOf($reading);
        $menu = $reading->menuRowsOf($frame);

        if ($hold->answer !== null && $menu !== null) {
            $source = HostInstructionSource::forWorker($this->generation);

            return DriverActions::of($this->keys($hold->answer, $menu, $frame, $source));
        }

        $actions = $isOverdue ? $this->stuck() : DriverActions::none();

        // A screen held for the same reason as the frame before says nothing new to the journal.
        if ($hold->reason === $this->hold) {
            return $actions;
        }

        $this->hold = $hold->reason;

        return DriverActions::of($this->activity(RuntimeActivity::Idle, $hold->reason))->then($actions);
    }

    /**
     * A start whose composer never came within its wait ends, holding what the screen showed.
     */
    private function stuck(): DriverActions
    {
        $hold = $this->hold === PauseReason::None ? PauseReason::UnknownScreen : $this->hold;

        return DriverActions::of(
            $this->activity(RuntimeActivity::Stopping, $hold),
            new StopHostProcessCommand(
                $this->process->id,
                $this->limits->stopGraceMs,
                $this->limits->stopForceMs,
                HostInstructionSource::forWorker($this->generation),
            ),
        );
    }

    /**
     * The composer is ready: the runtime is idle with nothing held, and the oldest waiting request goes in.
     */
    private function ready(HostFramePayload $frame): DriverActions
    {
        $actions = DriverActions::none();

        if (! $this->hasBeenReady || $this->hold !== PauseReason::None) {
            $this->hasBeenReady = true;
            $this->hold = PauseReason::None;
            $actions = DriverActions::of($this->activity(RuntimeActivity::Idle, PauseReason::None));
        }

        if ($this->isTaken) {
            return $actions;
        }

        $request = array_shift($this->waiting);

        if ($request === null) {
            return $actions;
        }

        $operation = DriverOperation::from($request->operation);

        $scripted = [
            DriverOperation::ChangeModel,
            DriverOperation::ChangeEffort,
            DriverOperation::KeyScript,
        ];

        if (in_array($operation, $scripted, true)) {
            return $actions->then($this->startScript($request, $operation, $frame));
        }

        return $actions->then($this->paste($request, $frame));
    }

    private function paste(ClaimedRequest $request, HostFramePayload $frame): DriverActions
    {
        $composer = $this->layout->composer->rowsOf($frame);
        $text = $this->pasteText($request);

        if ($composer === null) {
            $this->waiting = [
                $request,
                ...$this->waiting,
            ];

            return DriverActions::none();
        }

        $pasted = $text;

        if ($this->layout->isBracketedPaste) {
            $pasted = KeyScript::PASTE_START.$text.KeyScript::PASTE_END;
        }

        $this->delivery = $request;
        $this->onStage(DeliveryStage::Pasted, $composer, $frame);
        $this->enters = 0;
        $this->isEnterWritten = false;

        return DriverActions::of($this->keys($pasted, $composer, $frame, $this->sourceOf($request, self::PASTE_STEP)));
    }

    /**
     * A pasted prompt gets Enter once its echo held still, then again while the composer keeps the line, at most the
     * limit's times; a lost echo or a line never taken leaves the delivery uncertain.
     */
    private function delivered(ClaimedRequest $request, HostFramePayload $frame): DriverActions
    {
        $composer = $this->layout->composer->rowsOf($frame);
        $waited = $frame->captured - ($this->stageAt ??= $frame->captured);

        if ($this->stage === DeliveryStage::Pasted) {
            $hasEcho = $composer !== null && $this->hasPasteEcho($request, $composer, $frame);

            if ($hasEcho && self::isQuiet($composer, $frame)) {
                $this->awaitsRecoveredEcho = false;

                return $this->pressEnter($request, $composer, $frame);
            }

            // An echo that shows but still moves has arrived: the driver is busy redrawing, as Codex is while its
            // servers start, so it waits as long as a start may take to be ready.
            if ($waited > ($hasEcho ? $this->limits->readyWaitMs : $this->limits->echoWaitMs)) {
                return $this->uncertain($request);
            }

            return DriverActions::none();
        }

        if ($composer === null || $composer->guardOn($frame)->digest !== $this->stageRows) {
            return $this->startTurn($request, $frame);
        }

        if ($waited <= $this->limits->unsentLookMs) {
            return DriverActions::none();
        }

        if ($this->enters > $this->limits->unsentEnters) {
            return $this->uncertain($request);
        }

        return $this->pressEnter($request, $composer, $frame);
    }

    private function hasPasteEcho(ClaimedRequest $request, RowRange $composer, HostFramePayload $frame): bool
    {
        if (! $this->awaitsRecoveredEcho) {
            return $composer->guardOn($frame)->digest !== $this->stageRows;
        }

        $lines = array_slice($frame->rows, $composer->first, $composer->last - $composer->first);
        $prompt = $this->pasteText($request);
        $echo = rtrim(mb_substr(implode("\n", $lines), $this->layout->emptyCursorColumn));

        return $prompt !== '' && $echo === $prompt;
    }

    private function pasteText(ClaimedRequest $request): string
    {
        return (string) preg_replace(self::CONTROL_CHARACTERS, '', (string) $request->prompt());
    }

    /**
     * Enter for the pasted prompt, counted, so its instruction is the delivery's next.
     */
    private function pressEnter(ClaimedRequest $request, RowRange $composer, HostFramePayload $frame): DriverActions
    {
        $this->enters++;
        $this->onStage(DeliveryStage::Entered, $composer, $frame);
        $source = $this->sourceOf($request, self::ENTER_STEP.$this->enters);

        return DriverActions::of($this->keys(NavigationKey::Enter->bytes(), $composer, $frame, $source));
    }

    private function startTurn(ClaimedRequest $request, HostFramePayload $frame): DriverActions
    {
        $this->delivery = null;
        $this->turn = $request;
        $this->turnBegan = $frame->captured;
        $this->hasComposerLeft = false;

        return DriverActions::of(
            $this->progress($request, RequestProgress::Applying),
            $this->activity(RuntimeActivity::Running, PauseReason::None),
        );
    }

    /**
     * A turn ends once the composer left and came back ready and still, or stayed ready past the turn's start window.
     */
    private function turnEnded(ClaimedRequest $request, ScreenReading $reading, HostFramePayload $frame): DriverActions
    {
        // The whole screen holds still, not the composer alone: a driver may stream its answer above an open composer.
        $isScreenStill = array_all($frame->unchangedMs, fn (int $unchanged) => $unchanged >= $this->layout->composerStillMs);

        if ($reading->type !== ScreenType::PromptReady || ! $reading->isStill || ! $isScreenStill) {
            $this->hasComposerLeft = true;

            return DriverActions::none();
        }

        if (! $this->hasComposerLeft && $frame->captured - $this->turnBegan < $this->limits->turnStartWindowMs) {
            return DriverActions::none();
        }

        $end = new TurnEnd(composerLeft: $this->hasComposerLeft);
        $reports = [$this->endReport($request->requestId, $request->attempt, $end)];

        foreach ($this->interrupts as $requestId => $attempt) {
            $reports[] = $this->endReport($requestId, $attempt, $end);
        }

        $this->turn = null;
        $this->interrupts = [];
        $this->escapesPressed = [];

        return DriverActions::of(...$reports)->then($this->ready($frame));
    }

    private function startScript(
        ClaimedRequest $request,
        DriverOperation $operation,
        HostFramePayload $frame,
    ): DriverActions {
        [$name, $values] = match ($operation) {
            DriverOperation::ChangeModel => [
                'ChangeModel',
                ['model' => (string) $request->model],
            ],
            DriverOperation::ChangeEffort => [
                'ChangeEffort',
                ['effort' => (string) $request->effort],
            ],
            default => [
                (string) $request->script,
                ScriptParameter::byName($request->scriptParameters),
            ],
        };

        $script = $this->catalogue->scriptFor($this->profile->family(), $this->profile->build(), $name);
        $this->script = new KeyScriptRun($script, $values, $request->scriptStep ?? 0);
        $this->scriptRequest = $request;

        return $this->scripted($this->script, $frame);
    }

    /**
     * One frame of a running key script: its key goes, or it finishes, or it ends without a key.
     */
    private function scripted(KeyScriptRun $run, HostFramePayload $frame): DriverActions
    {
        $request = $this->scriptRequest;
        $move = $this->scripts->moveOn($this->layout, $run, $frame);
        $this->script = $move->run;

        if ($request === null) {
            return DriverActions::none();
        }

        $isOver = $move->type !== KeyMoveType::Wait && $move->type !== KeyMoveType::Send;

        if ($this->replaying !== null && $isOver) {
            return $this->replayEnded($this->replaying, $request, $move, $frame);
        }

        return match ($move->type) {
            KeyMoveType::Wait => DriverActions::none(),
            KeyMoveType::Send => DriverActions::of($this->scriptKeys($move, $frame, $request)),
            KeyMoveType::Finished => $this->isRound($request)
                ? $this->roundEnded($request, $frame, null)
                : $this->scriptEnded($request, RequestProgress::Applied, null),
            KeyMoveType::Uncertain => $this->scriptUncertain($request, $move, $frame),
            KeyMoveType::Failed => $this->isRound($request)
                ? $this->roundEnded($request, $frame, self::ROUND_FAILED)
                : $this->scriptEnded($request, RequestProgress::Failed, null),
        };
    }

    private function scriptKeys(KeyMove $move, HostFramePayload $frame, ClaimedRequest $request): SendHostKeysCommand
    {
        $this->keyInstructions++;

        return new SendHostKeysCommand(
            $this->process->id,
            $move->keys,
            $move->guardOn($frame),
            $this->process->refresh()->input_generation,
            $this->sourceOf($request, "key-{$this->keyInstructions}"),
        );
    }

    /**
     * A script that cannot be certain of its next key ends without one: an entry the menu does not show is
     * unavailable, any other doubt leaves the change uncertain.
     */
    private function scriptUncertain(ClaimedRequest $request, KeyMove $move, HostFramePayload $frame): DriverActions
    {
        if ($this->isRound($request)) {
            return $this->roundEnded($request, $frame, $move->reason->value ?? self::ROUND_FAILED);
        }

        $isNamedScript = $request->operation === DriverOperation::KeyScript->value;

        if ($isNamedScript && ! $frame->isRedacted && $move->reason !== null) {
            return $this->navigationNeeded($request, $move, $move->reason, $frame);
        }

        if ($move->reason === NavigationReason::LabelMissing) {
            return $this->scriptEnded($request, RequestProgress::Failed, RequestOutcome::EntryUnavailable);
        }

        return $this->scriptEnded($request, RequestProgress::DeliveryUncertain, null);
    }

    /**
     * A named key script that cannot be certain of its next key asks the main agent to navigate: the journal is told
     * why, at which step, and the screen it stopped on with its fingerprint, its rows redacted.
     */
    private function navigationNeeded(
        ClaimedRequest $request,
        KeyMove $move,
        NavigationReason $reason,
        HostFramePayload $frame,
        string|null $staleEntryId = null,
    ): DriverActions {
        $this->script = null;
        $this->scriptRequest = null;
        $this->stalled = $request;
        $reading = $this->classifier->readingOf($this->layout, $frame);
        $menu = $reading->menu?->name;
        $digest = $this->fingerprints->of($this->layout, $this->profile->family(), $frame, $menu);
        $entries = $this->layout->optionList()->entriesOf($frame);

        $screen = new NavigationScreen(
            array_map(ScreenDigest::redacted(...), $frame->rows),
            $entries?->highlighted,
            self::generationOf($frame),
        );

        $uncertainty = new NavigationUncertainty($reason, $move->run->step, $digest, $screen, $staleEntryId);
        $key = "{$request->requestId}:{$request->attempt}:{$move->run->step}";

        if ($this->refused !== []) {
            $key .= ':refused:'.implode(',', $this->refused);
        }

        return DriverActions::of(new RaiseNavigationCommand(
            $this->process->host_id,
            (string) $this->process->agent_runtime_id,
            $key,
            $request->requestId,
            $request->attempt,
            $uncertainty,
            $this->refused,
        ));
    }

    /**
     * A replayed library entry ended: proven, the script goes on from its next step or is done; failed after its first
     * step or without its proof, it is marked stale and navigation is raised again without it. Failed at its first
     * step, it is only refused, as two menus may share a fingerprint.
     */
    private function replayEnded(
        LibraryEntryAnswer $entry,
        ClaimedRequest $request,
        KeyMove $move,
        HostFramePayload $frame,
    ): DriverActions {
        $this->replaying = null;
        $this->script = null;
        $this->refused[] = $entry->id;

        if ($move->type === KeyMoveType::Finished) {
            return $this->replayProven($entry, $request);
        }

        $isLastStep = $move->run->isOnLastStep();
        $isStale = $move->run->step > 0 || ($entry->proof !== '' && $isLastStep);
        $reason = $isStale ? NavigationReason::StaleEntry : ($move->reason ?? NavigationReason::NoEntry);
        $actions = DriverActions::none();

        if ($isStale) {
            $actions = DriverActions::of(new MarkMenuEntryStaleCommand(
                $this->process->host_id,
                $entry->id,
                (string) $this->process->agent_runtime_id,
                $move->reason ?? NavigationReason::NoProof,
                $move->run->step,
                $this->profile->build(),
                array_map(ScreenDigest::redacted(...), $frame->rows),
            ));
        }

        $stalledAt = new KeyScriptRun($move->run->script, $move->run->values, (int) $request->scriptStep);

        $raise = $this->navigationNeeded(
            $request,
            KeyMove::uncertain($stalledAt, $reason),
            $reason,
            $frame,
            $isStale ? $entry->id : null,
        );

        return $actions->then($raise);
    }

    private function replayProven(LibraryEntryAnswer $entry, ClaimedRequest $request): DriverActions
    {
        $this->stalled = null;
        $this->refused = [];

        $replayed = new NotifyEntryReplayedCommand(
            $this->process->host_id,
            $entry->id,
            (string) $this->process->agent_runtime_id,
            "{$request->requestId}:{$request->attempt}:replay:{$entry->id}",
        );

        if ($entry->nextStep === null || $this->frame === null) {
            $this->scriptRequest = null;

            return DriverActions::of($replayed, $this->progress($request, RequestProgress::Applied));
        }

        $build = $this->profile->build();
        $script = $this->catalogue->scriptFor($this->profile->family(), $build, (string) $request->script);
        $values = ScriptParameter::byName($request->scriptParameters);
        $this->script = new KeyScriptRun($script, $values, $entry->nextStep);
        $this->scriptRequest = $request;

        return DriverActions::of($replayed)->then($this->scripted($this->script, $this->frame));
    }

    /**
     * The main agent's round on the stalled screen goes as a short key script of its own: its keys, a choice or a
     * confirmation by label, a typed parameter, or a look for its proof; refused on a screen that changed since the
     * main agent saw it.
     */
    private function navigate(ClaimedRequest $request): DriverActions
    {
        $round = $request->navigationRound;

        if ($round === null || $this->frame === null) {
            return DriverActions::of($this->progress($request, RequestProgress::Failed));
        }

        if ($round->generation !== self::generationOf($this->frame)) {
            return $this->roundEnded($request, $this->frame, self::SCREEN_CHANGED);
        }

        $values = ScriptParameter::byName($request->scriptParameters);
        $steps = self::roundSteps($round, $values);
        $script = new KeyScript('navigation', $this->profile->family(), $this->profile->build(), [], $steps);
        $this->script = new KeyScriptRun($script, $values);
        $this->scriptRequest = $request;

        return $this->scripted($this->script, $this->frame);
    }

    /**
     * @param  array<string, string>  $values
     * @return list<KeyStep>
     */
    private static function roundSteps(NavigationRound $round, array $values): array
    {
        $still = ScreenExpectation::still();

        return match (true) {
            $round->keys !== [] => array_map(
                fn (NavigationKey $key) => KeyStep::press($key->value, $still, $key->bytes()),
                $round->keys,
            ),
            $round->choose !== null => [KeyStep::chooseOnScreen($round->choose)],
            $round->confirm !== null => [KeyStep::confirmOnScreen($round->confirm)],
            $round->typeParameter !== null => [
                KeyStep::press("type {$round->typeParameter}", $still, $values[$round->typeParameter] ?? ''),
            ],
            default => [KeyStep::evidence('see the proof', (string) $round->proof)],
        };
    }

    private function isRound(ClaimedRequest $request): bool
    {
        return $request->operation === DriverOperation::Navigate->value;
    }

    /**
     * A round ended: the journal is told the screen it left, its rows redacted, whether its proof showed, and the
     * refusal that stopped it.
     */
    private function roundEnded(ClaimedRequest $request, HostFramePayload $frame, string|null $refusal): DriverActions
    {
        $this->script = null;
        $this->scriptRequest = null;
        $entries = $this->layout->optionList()->entriesOf($frame);
        $hasProof = $refusal === null && $request->navigationRound?->proof !== null;

        $report = new NavigationRoundReport(
            array_map(ScreenDigest::redacted(...), $frame->rows),
            $entries?->highlighted,
            self::generationOf($frame),
            $hasProof,
            $refusal,
        );

        return DriverActions::of(new NotifyRequestProgressCommand(
            $this->process->host_id,
            $request->requestId,
            $request->attempt,
            RequestProgress::Applied,
            null,
            null,
            navigation: $report,
        ));
    }

    /**
     * The generation of the screen drawn: when it last changed by the host's clock, the same on every frame of an
     * unchanged screen, so a round refuses a screen that changed since the main agent saw it.
     */
    private static function generationOf(HostFramePayload $frame): int
    {
        if ($frame->unchangedMs === []) {
            return $frame->captured;
        }

        return $frame->captured - min($frame->unchangedMs);
    }

    private function scriptEnded(
        ClaimedRequest $request,
        RequestProgress $progress,
        RequestOutcome|null $outcome,
    ): DriverActions {
        $this->script = null;
        $this->scriptRequest = null;

        return DriverActions::of(new NotifyRequestProgressCommand(
            $this->process->host_id,
            $request->requestId,
            $request->attempt,
            $progress,
            null,
            $outcome,
        ));
    }

    private function uncertain(ClaimedRequest $request): DriverActions
    {
        $this->delivery = null;
        $this->awaitsRecoveredEcho = false;

        return DriverActions::of($this->progress($request, RequestProgress::DeliveryUncertain));
    }

    private function onStage(DeliveryStage $stage, RowRange $composer, HostFramePayload $frame): void
    {
        $this->stage = $stage;
        $this->stageRows = $composer->guardOn($frame)->digest;
        $this->stageAt = $frame->captured;
    }

    /**
     * Whether each of the composer's rows held still long enough that an Enter never lands in the paste's read.
     */
    private static function isQuiet(RowRange $composer, HostFramePayload $frame): bool
    {
        return array_all($composer->rows(), fn (int $row) => ($frame->unchangedMs[$row] ?? 0) >= self::ECHO_QUIET_MS);
    }

    /**
     * The keys, guarded by the rows of the frame they were read on.
     */
    private function keys(
        string $bytes,
        RowRange $rows,
        HostFramePayload $frame,
        HostInstructionSource $source,
    ): SendHostKeysCommand {
        return new SendHostKeysCommand(
            $this->process->id,
            $bytes,
            $rows->guardOn($frame),
            $this->process->refresh()->input_generation,
            $source,
        );
    }

    private function sourceOf(ClaimedRequest $request, string $step): HostInstructionSource
    {
        return HostInstructionSource::forStep($request->requestId, $step, $request->attempt, $this->generation);
    }

    private function progress(ClaimedRequest $request, RequestProgress $progress): NotifyRequestProgressCommand
    {
        return new NotifyRequestProgressCommand(
            $this->process->host_id,
            $request->requestId,
            $request->attempt,
            $progress,
            null,
            null,
        );
    }

    private function endReport(string $requestId, int $attempt, TurnEnd $end): NotifyRequestProgressCommand
    {
        return new NotifyRequestProgressCommand(
            $this->process->host_id,
            $requestId,
            $attempt,
            $end->progress(),
            null,
            $end->outcome(),
            turnEnd: $end,
        );
    }

    /**
     * What the runtime is doing now, under its process generation as it stands, so a terminal its host restarted after a
     * crash reports under the generation of the process it now draws.
     */
    private function activity(RuntimeActivity $activity, PauseReason $hold): NotifyRuntimeActivityCommand
    {
        $runtime = AgentRuntime::query()->whereKey($this->process->agent_runtime_id);

        return new NotifyRuntimeActivityCommand(
            $this->process->host_id,
            (string) $this->process->agent_runtime_id,
            $activity,
            $hold,
            (int) $runtime->value('process_generation'),
        );
    }

    private function snapshot(): TakeHostProcessSnapshotCommand
    {
        $source = HostInstructionSource::forWorker($this->generation);

        return new TakeHostProcessSnapshotCommand($this->process->id, $source);
    }
}
