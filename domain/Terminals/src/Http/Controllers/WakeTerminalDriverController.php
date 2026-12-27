<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Http\Middleware\ActAsDriverRun;
use Domain\Terminals\Dto\DriverLine;
use Domain\Terminals\Enums\WaiterAction;
use Domain\Terminals\Enums\WaiterHeader;
use Domain\Terminals\Http\Requests\TerminalWakeRequest;
use Domain\Terminals\Http\Requests\WakeTerminalDriverOnceRequest;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Support\TurnInterrupts;
use Domain\Terminals\Support\WaiterReportRecorder;
use Domain\Terminals\Support\WaiterRunReader;
use Domain\Terminals\Support\WakeLineTaker;
use Illuminate\Http\Response;
use Illuminate\Support\Sleep;

/**
 * Gives the waiter beside a driver in a terminal the line that starts a turn of the driver, an interrupt when the user
 * stopped its turn, also while the driver works, or no content while no work waits for its agent or it works on a turn.
 */
final readonly class WakeTerminalDriverController
{
    /**
     * The longest time an idle waiter waits for work in one request.
     */
    private const int WAIT_SECONDS = 25;

    public function __construct(
        private TerminalProcessQueue $processes,
        private WaiterReportRecorder $reports,
        private TurnInterrupts $interrupts,
        private WakeLineTaker $lines,
        private WaiterRunReader $runs,
    ) {}

    /**
     * Waits for a wake line, a new turn or pending process work.
     */
    public function __invoke(TerminalWakeRequest $request): Response
    {
        $run = $this->runs->read(ActAsDriverRun::runOf($request)->id);

        $this->reports->record($run, $request);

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
                    headers: [WaiterHeader::PollSoon->value => 'yes'],
                );
            }

            if ($this->isMoving($run->id)) {
                return self::noLine();
            }

            foreach ($this->lines->takeFor($run) as $line) {
                return self::lineReply($line);
            }

            if ($second < self::WAIT_SECONDS) {
                Sleep::for(1)->second();

                $run = $this->runs->read($run->id);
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
        $run = $this->runs->read(ActAsDriverRun::runOf($request)->id);

        if ($this->interrupts->takeFor($run)) {
            return self::interruptReply();
        }

        if ($run->isWorkingOnTurn() || $this->isMoving($run->id)) {
            return self::noLine();
        }

        return $this->lines->takeFor($run)->map(self::lineReply(...))->getOrElse(self::noLine());
    }

    /**
     * Whether the current launcher has to finish a move before receiving another turn.
     */
    private function isMoving(string $runId): bool
    {
        return MachineAgent::query()->forRun($runId)->whereNotNull('move')->exists();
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
        $headers = [WaiterHeader::DeliveryMethod->value => WaiterAction::Interrupt->value];

        return new Response(status: Response::HTTP_OK, headers: $headers);
    }

    /**
     * The line as text, naming the way to reach the driver when the run belongs to a terminal chat.
     */
    private static function lineReply(DriverLine $line): Response
    {
        $response = new Response($line->text, Response::HTTP_OK, ['Content-Type' => 'text/plain; charset=utf-8']);

        foreach ($line->deliveryMethod as $deliveryMethod) {
            $response->headers->set(WaiterHeader::DeliveryMethod->value, $deliveryMethod);
        }

        return $response;
    }
}
