<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Middleware;

use App\Deprecated\Access\Exceptions\ActorNotAllowed;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\CommandName;
use App\Deprecated\Bus\Contracts\CommandMiddleware;
use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Bus\RequestKey;
use App\Deprecated\Support\CommandRegistry;
use App\Deprecated\Support\Reads\Dtos\ReadCount;
use App\Deprecated\Support\Reads\ReadMeter;
use Closure;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Logs one line per command: name, owner, actor, models loaded, queries run and outcome, at debug for the journal's
 * own; a refused authorization is also audited with its authority and request key. No field of the command is
 * logged, since a message body or a rule's text is private.
 *
 * @deprecated
 */
final readonly class LogCommand implements CommandMiddleware
{
    public function __construct(
        private LoggerInterface $log,
        private ReadMeter $meter,
        private CommandRegistry $registry,
        private CurrentActor $actors,
        private RequestKey $key,
    ) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        $this->meter->begin();

        try {
            $commandReply = $next($call);
        } catch (ActorNotAllowed $refusal) {
            $this->write($call, $this->meter->end(), 'refused: '.class_basename($refusal));
            $this->audit($call, $refusal);

            throw $refusal;
        } catch (Throwable $failure) {
            $end = $this->meter->end();

            $outcome = $this->outcome($failure);

            $this->write(
                $call,
                $end,
                $outcome,
            );

            throw $failure;
        }

        $counts = $this->meter->end();

        if ($call->isRunByJournal()) {
            $this->log->debug($this->lineOf($call, 'done'), $this->contextOf($call, $counts, 'done'));
        } else {
            $this->write($call, $counts, 'done');
        }

        return $commandReply;
    }

    private function write(CommandCall $call, ReadCount $counts, string $outcome): void
    {
        $this->log->info($this->lineOf($call, $outcome), $this->contextOf($call, $counts, $outcome));
    }

    private function lineOf(CommandCall $call, string $outcome): string
    {
        return 'Command '.CommandName::of($call->name()).' '.$outcome;
    }

    /**
     * @return array{
     *     command: string,
     *     owner: string,
     *     actor: string|null,
     *     models_loaded: int,
     *     queries_run: int,
     *     outcome: string,
     * }
     */
    private function contextOf(CommandCall $call, ReadCount $counts, string $outcome): array
    {
        return [
            'command' => $call->name(),
            'owner' => $call->owner(),
            'actor' => $call->actorText(),
            'models_loaded' => $counts->modelsLoaded,
            'queries_run' => $counts->queriesRun,
            'outcome' => $outcome,
        ];
    }

    /**
     * Who was refused what, under which authority and request; never the subject's content, a credential or a
     * signature.
     */
    private function audit(CommandCall $call, ActorNotAllowed $refusal): void
    {
        $refusalMessage = 'Authorization refused for '.CommandName::of($call->name());

        $this->log->warning($refusalMessage, [
            'command' => $call->name(),
            'actor' => $call->actorText(),
            'authority' => $this->actors->authority()->description(),
            'request_key' => $this->key->keyOfCurrentCommand(),
            'refusal' => $refusal->getMessage(),
        ]);
    }

    private function outcome(Throwable $failure): string
    {
        if ($this->isCommandRefusal($failure)) {
            return 'refused: '.class_basename($failure);
        }

        return 'failed: '.class_basename($failure);
    }

    /** @phpstan-assert-if-true CommandRefusal $failure */
    private function isCommandRefusal(Throwable $failure): bool
    {
        return $failure instanceof CommandRefusal;
    }
}
