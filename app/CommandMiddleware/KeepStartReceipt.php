<?php

declare(strict_types=1);

namespace App\CommandMiddleware;

use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Drivers\Contracts\DriverCatalogue;
use App\Bus\CommandCall;
use App\Bus\Contracts\CommandFacts;
use App\Bus\Contracts\CommandMiddleware;
use App\Contracts\Refusals\StartRefusal;
use App\Events\Sessions\AgentImageRefused;
use App\Exceptions\DriverCapabilityUnsupported;
use App\Exceptions\ImageUnverified;
use App\Models\Sessions\SessionRequest;
use App\Sessions\HeldStartRefusals;
use App\Sessions\StartRequestLock;
use App\Support\ActorReference;
use App\Support\StackTransaction;
use App\Values\PinnedDriver;
use App\Values\StartRequest;
use Closure;
use Illuminate\Database\DatabaseManager;
use Throwable;

/**
 * Around a start's transaction, one request id at a time: a start that opens its own transaction first commits its
 * intent, and keeps a typed refusal on that record once the transaction has rolled back; a start inside another
 * command's transaction keeps it there and holds it for after that transaction's rollback.
 */
final readonly class KeepStartReceipt implements CommandMiddleware
{
    public function __construct(
        private DatabaseManager $databases,
        private StartRequestLock $locks,
        private HeldStartRefusals $heldRefusals,
        private DriverCatalogue $drivers,
        private StackTransaction $transaction,
        private CommandFacts $facts,
    ) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        $command = $call->command();

        if (! $command instanceof StartAgentCommand) {
            return $next($call);
        }

        $request = $command->request;
        $requester = $command->dispatchedBy();
        $start = fn () => $next($call);

        return $this->locks->hold(
            $request->requestId,
            fn () => $this->databases->connection()->transactionLevel() === 0
                ? $this->startInOwnTransaction($request, $requester, $start)
                : $this->startInOpenTransaction($request, $requester, $start),
        );
    }

    /**
     * The intent commits in a transaction of its own before admission, so the refusal finds its record after the
     * rollback; a failure that is no refusal leaves the key free again.
     *
     * @param  Closure(): mixed  $start
     */
    private function startInOwnTransaction(
        StartRequest $request,
        ActorReference $requester,
        Closure $start,
    ): mixed {
        $pin = $this->pinOf($request);
        $intent = $this->transaction->run(fn () => SessionRequest::create($request, $pin, $requester));

        try {
            return $start();
        } catch (StartRefusal $refusal) {
            $this->transaction->run(function () use ($intent, $refusal, $request, $requester): void {
                $intent->refuse($refusal);

                // A refused image is published on the bus, so a local development journal can record its own build's image.
                if ($refusal instanceof ImageUnverified) {
                    $refused = new AgentImageRefused($refusal->imageReference, $request, $requester);
                    $this->facts->publishAfterCommit($refused);
                }
            });

            throw $refusal;
        } catch (Throwable $failure) {
            $this->transaction->run(fn () => $intent->forgetIntent());

            throw $failure;
        }
    }

    /**
     * @param  Closure(): mixed  $start
     */
    private function startInOpenTransaction(
        StartRequest $request,
        ActorReference $requester,
        Closure $start,
    ): mixed {
        try {
            return $start();
        } catch (StartRefusal $refusal) {
            $pin = $this->pinOf($request);
            SessionRequest::create($request, $pin, $requester)->refuse($refusal);
            $this->heldRefusals->hold($request, $pin, $requester, $refusal);

            throw $refusal;
        }
    }

    /**
     * @throws DriverCapabilityUnsupported
     */
    private function pinOf(StartRequest $request): PinnedDriver
    {
        return $this->drivers->pinned(
            $request->selection->driver,
            $request->driverType,
            $request->neededCapabilities(),
        );
    }
}
