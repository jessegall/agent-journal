<?php

declare(strict_types=1);

namespace App\Bus\CommandMiddleware;

use App\Actors\Contracts\CurrentActor;
use App\Bus\CommandCall;
use App\Bus\CommandName;
use App\Bus\Contracts\CommandMiddleware;
use App\Bus\Contracts\CommandRefusal;
use App\Bus\RequestKey;
use App\Exceptions\ActorNotAllowed;
use App\Reads\ReadMeter;
use App\Reads\Values\ReadCounts;
use App\Support\CommandRegistry;
use Closure;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Logs one line per command: its name, owner, actor, the models it loaded and queries it ran, every retry included,
 * and how it ended; one the journal itself finished is a debug line, as the engine runs several each second. A
 * refused authorization is also audited, after the rollback, with its authority and the request key. Never a field
 * of the command, since a message body or a rule's text is private.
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
            $this->write(
                $call,
                $this->meter->end(),
                $failure instanceof CommandRefusal
                    ? 'refused: '.class_basename($failure)
                    : 'failed: '.class_basename($failure),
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

    private function write(CommandCall $call, ReadCounts $counts, string $outcome): void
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
    private function contextOf(CommandCall $call, ReadCounts $counts, string $outcome): array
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
        $authorize = $this->registry->authorizeOf($call->name());

        $this->log->warning('Authorization refused for '.CommandName::of($call->name()), [
            'command' => $call->name(),
            'actor' => $call->actorText(),
            ...$authorize?->auditFields() ?? [],
            'authority' => $this->actors->authority()->description(),
            'request_key' => $this->key->keyOfCurrentCommand(),
            'refusal' => $refusal->getMessage(),
        ]);
    }
}
