<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Contracts\KnownFrameReader;
use App\Engine\States\Enums\HookType;
use App\Http\Middleware\ActAsDriverRun;
use Domain\Terminals\Http\Requests\TerminalWakeRequest;
use Domain\Terminals\Http\Requests\WakeTerminalDriverOnceRequest;
use Domain\Terminals\Menus\SettingsMenuReader;
use Domain\Terminals\Support\LostProcesses;
use Domain\Terminals\Support\ProcessorTimeRecorder;
use Domain\Terminals\Support\TurnInterrupts;
use Illuminate\Http\Response;
use Illuminate\Support\Sleep;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Gives the waiter beside a driver in a terminal the line that starts a turn of the driver, an interrupt when the user
 * stopped its turn, also while the driver works, or no content while no work waits for its agent or it works on a turn.
 */
final readonly class WakeTerminalDriverController
{
    /**
     * The header that names how the driver is reached, as its owner chose in the terminal settings.
     */
    public const string DELIVERY_METHOD_HEADER = 'Journal-Wake-Way';

    /**
     * The way that makes the waiter interrupt the driver's turn with Escape, in place of a line.
     */
    public const string INTERRUPT_WAY = 'interrupt';

    /**
     * The way of a line that sets the model or the effort of the driver, which is typed for its user and starts no turn.
     */
    public const string SETTINGS_WAY = 'settings';

    /**
     * The longest time an idle waiter waits for work in one request.
     */
    private const int WAIT_SECONDS = 25;

    public function __construct(
        private CommandBus $commands,
        private SettingsMenuReader $settings,
        private TerminalProcessQueue $processes,
        private LostProcesses $lost,
        private ProcessorTimeRecorder $times,
        private TurnInterrupts $interrupts,
        private KnownFrameReader $frames,
        private DriverRunStore $runs,
    ) {}

    /**
     * Waits for a wake line, a new turn or pending process work.
     */
    public function __invoke(TerminalWakeRequest $request): Response
    {
        $run = $this->readRun(ActAsDriverRun::runOf($request)->id);

        $this->lost->endFor($run->id, $request);

        $this->times->record($run->actorId, $request);

        for ($second = 0; $second <= self::WAIT_SECONDS; $second++) {
            if ($run->isEnded) {
                return new Response(status: Response::HTTP_UNAUTHORIZED);
            }

            if ($this->interrupts->takeFor($run)) {
                return self::interruptReply();
            }

            if ($run->isWorkingOnTurn() || $this->processes->hasWork($run->id)) {
                return new Response(
                    status: Response::HTTP_NO_CONTENT,
                    headers: [TakeTerminalProcessWorkController::POLL_HEADER => 'yes'],
                );
            }

            $reply = $this->lineFor($run);

            if ($reply->getStatusCode() === Response::HTTP_OK) {
                return $reply;
            }

            if ($second < self::WAIT_SECONDS) {
                Sleep::for(1)->second();
                $run = $this->readRun($run->id);
            }
        }

        return self::noLine();
    }

    /**
     * The immediate wake answer for an older terminal bundle.
     *
     * @param  WakeTerminalDriverOnceRequest  $request
     * @return Response
     *
     * @deprecated New terminal bundles use the long poll.
     */
    public function once(WakeTerminalDriverOnceRequest $request): Response
    {
        $run = $this->readRun(ActAsDriverRun::runOf($request)->id);

        if ($this->interrupts->takeFor($run)) {
            return self::interruptReply();
        }

        if ($run->isWorkingOnTurn()) {
            return self::noLine();
        }

        return $this->lineFor($run);
    }

    /**
     * The line that starts a turn now. The states of an agent are read only when one of them can give it, as that locks
     * its stack.
     */
    public function lineFor(DriverRunContract $run): Response
    {
        if (! $this->frames->canAnswer($run->actorId, HookType::WakeRequested)) {
            return self::noLine();
        }

        $call = HookCall::ofHookType(HookType::WakeRequested);
        $reply = $this->commands->dispatch(new ListenHookCommand($run->actorId, $call));

        foreach ($reply->context as $line) {
            return $this->waitingLine($run, $line);
        }

        return self::noLine();
    }

    /**
     * No line: nothing waits, or the driver takes what waits with its next hook call.
     */
    private static function noLine(): Response
    {
        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /**
     * No line, with the way that interrupts the driver's turn.
     */
    private static function interruptReply(): Response
    {
        return new Response(status: Response::HTTP_OK, headers: [self::DELIVERY_METHOD_HEADER => self::INTERRUPT_WAY]);
    }

    /**
     * The waiting line as text, naming the way to reach the driver when the run belongs to a terminal chat.
     */
    private function waitingLine(DriverRunContract $run, string $line): Response
    {
        $response = new Response($line, Response::HTTP_OK, ['Content-Type' => 'text/plain; charset=utf-8']);

        foreach ($this->settings->deliveryMethodOf($run->id) as $deliveryMethod) {
            $response->headers->set(self::DELIVERY_METHOD_HEADER, $deliveryMethod);
        }

        return $response;
    }

    /**
     * The run as it is now, with whether its driver works on a turn.
     */
    private function readRun(string $runId): DriverRunContract
    {
        $filters = DriverRunFilters::all()->only($runId)->withActivity();

        return $this->runs->findFirst($filters)->getOrThrow(new NotFoundHttpException());
    }
}
