<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Actors\RunningJobs;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandMiddleware;
use App\Engine\Bus\Contracts\CompletingCommand;
use App\Engine\Bus\Contracts\MessageRecorder;
use App\Engine\Bus\Contracts\OutlivesRefusal;
use App\Engine\Bus\Contracts\RecoverableMessage;
use App\Engine\Bus\Contracts\StagesData;
use App\Engine\Bus\Exceptions\NestedCommandRefused;
use App\Engine\Bus\Middleware\BindAuthenticatedActorMiddleware;
use App\Engine\Data\Contracts\StagedData;
use App\Engine\Domains\DomainModel;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\IsolationLevel;
use App\Engine\Domains\LimitedConnection;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use Generator;
use Illuminate\Contracts\Bus;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\DeadlockException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Support\Arr;
use Override;
use PDOException;
use Throwable;

/**
 * Runs a command through its middleware to its handler in its own transaction, then, once the transaction has
 * committed, sends in order what the command's models raised and what its handler yielded.
 */
final class CommandBus implements Contracts\CommandBus
{
    /**
     * How often a command is done at most, when others keep changing what it read.
     */
    private const int ATTEMPT_LIMIT = 10;

    /**
     * The longest rest before a command is done again, as a power of two in milliseconds.
     */
    private const int PAUSE_POWER_LIMIT = 6;

    /**
     * The code of a failure after which Laravel does a transaction again.
     */
    private const int DONE_AGAIN_CODE = 40001;

    /**
     * What PostgreSQL gives when it refuses one of two transactions that met: a serialization failure and a deadlock.
     */
    public const array MET_CODES = ['40001', '40P01'];

    /**
     * The command that runs now; none between commands.
     *
     * @var Option<Command<*>>
     */
    private Option $running;

    /**
     * What the running command and those inside it staged.
     *
     * @var list<StagedData>
     */
    private array $staged = [];

    /**
     * @param  Container  $container
     * @param  HandlerRegistry  $handlers
     * @param  MessageCollector  $messages
     * @param  LimitedConnection  $database
     * @param  Events\Dispatcher  $events
     * @param  Bus\Dispatcher  $jobs
     * @param  ReflectorFactory  $reflectors
     * @param  DomainRegistry  $domains  leaves out a yielded message marked for an optional domain that is off
     * @param  DisplayDelivery  $displays
     * @param  BusOutbox  $outbox
     * @param  MessagesBeingSent  $sending
     * @param  MessageRecorder  $recorder
     * @param  list<class-string<CommandMiddleware>>  $middleware  the steps every command passes, in order; each is
     *                                                             made for the request that runs the command
     */
    public function __construct(
        private readonly Container $container,
        private readonly HandlerRegistry $handlers,
        private readonly MessageCollector $messages,
        private readonly LimitedConnection $database,
        private readonly Events\Dispatcher $events,
        private readonly Bus\Dispatcher $jobs,
        private readonly ReflectorFactory $reflectors,
        private readonly DomainRegistry $domains,
        private readonly DisplayDelivery $displays,
        private readonly BusOutbox $outbox,
        private readonly MessagesBeingSent $sending,
        private readonly MessageRecorder $recorder,
        private readonly array $middleware,
    ) {
        $this->running = new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dispatchAfterCommit(Command $command): void
    {
        $bus = $this->currentBus();

        if ($bus->running->isEmpty()) {
            $bus->dispatch($command);

            return;
        }

        $bus->messages->collect($command);
    }

    /**
     * What the handler gives back: a model as its resource, anything else as it is. Inside a command marked Atomic the
     * command runs at once in the same transaction.
     *
     * @template TReturn
     *
     * @param  Command<TReturn>  $command
     * @return TReturn
     */
    #[Override]
    public function dispatch(Command $command): mixed
    {
        $bus = $this->currentBus();

        if ($bus->running->isDefined()) {
            return $bus->runInside($bus->running->get(), $command);
        }

        return self::receiptOf($bus->run($command));
    }

    /**
     * The bus of the work that runs now: another one than this when a program kept this one from an earlier round.
     */
    private function currentBus(): self
    {
        if ($this->running->isDefined()) {
            return $this;
        }

        return $this->container->make(self::class);
    }

    /**
     * Runs the command in a transaction of its own, sends what it collected, and gives what its handler gave back.
     */
    private function run(Command $command): mixed
    {
        return $this->recorder->during($command, fn (): mixed => $this->runWithData($command));
    }

    /**
     * Runs the command with the data it staged, and drops what nobody took of that.
     */
    private function runWithData(Command $command): mixed
    {
        $outer = $this->staged;

        $this->staged = [];

        try {
            [$result, $keptIds] = $this->runInTransaction($command, $this->stage($command));
        } finally {
            $this->dropStaged();

            $this->staged = $outer;
        }

        $this->sendCollected($keptIds);

        return $result;
    }

    /**
     * Does the work outside the database that the command needs, and gives what its handler staged for it.
     *
     * @param  Command<*>  $command
     * @return list<StagedData>
     */
    private function stage(Command $command): array
    {
        $handler = $this->container->make($this->handlers->handlerOf($command::class));
        $own = $this->stagedData($handler, $command);

        foreach ([...self::stagedIn($command), ...$own] as $data) {
            $this->staged[] = $data;

            $data->stage();
        }

        return $own;
    }

    /**
     * The command as its handler stages it: an authenticated one with the actor it runs as.
     *
     * @param  Command<*>  $command
     * @return Command<*>
     */
    private function boundFor(Command $command): Command
    {
        return $this->container->make(BindAuthenticatedActorMiddleware::class)->bound($command);
    }

    /**
     * Removes what was staged and not taken. A failure is reported and leaves the command's outcome as it is.
     */
    private function dropStaged(): void
    {
        foreach ($this->staged as $data) {
            rescue($data->dropStaged(...));
        }
    }

    /**
     * The data in the command that is staged.
     *
     * @param  Command  $command
     * @return list<StagedData>
     */
    private static function stagedIn(Command $command): array
    {
        $found = [];

        foreach (get_object_vars($command) as $value) {
            foreach (Arr::wrap($value) as $item) {
                if ($item instanceof StagedData) {
                    $found[] = $item;
                }
            }
        }

        return $found;
    }

    /**
     * Sends every message the command collected, and then the event that they are sent. A failure stops none of the
     * others: the first is thrown after them and each later one is reported. A message marked for recovery stays in the
     * outbox when it fails. The outbox leaves them alone meanwhile, however long that takes.
     *
     * @param  array<int, string>  $keptIds  the id each kept message has in the outbox, by its place
     */
    private function sendCollected(array $keptIds): void
    {
        $messages = $this->messages->pullAll();
        $sentIds = array_values($keptIds);
        $failure = new None();

        $this->sending->begin($sentIds);

        foreach ($messages as $position => $message) {
            rescue($this->sending->holdOn(...));

            try {
                $this->displays->attempt($message::class, fn () => $this->sendLoaded($message));
            } catch (Throwable $thrown) {
                if ($message instanceof RecoverableMessage && isset($keptIds[$position])) {
                    unset($keptIds[$position]);

                    report($thrown);

                    continue;
                }

                if ($failure->isDefined()) {
                    report($thrown);

                    continue;
                }

                $failure = new Some($thrown);
            }
        }

        $settled = $this->sending->finish($sentIds, array_values($keptIds));

        $this->outbox->forget($settled);

        if ($messages !== []) {
            $this->events->dispatch(new MessagesSent());
        }

        foreach ($failure as $thrown) {
            throw $thrown;
        }
    }

    /**
     * What a command gives back for its handler's result: a model as its resource, a list item by item, an Option by
     * what it holds, anything else as it is.
     */
    private static function receiptOf(mixed $result): mixed
    {
        if ($result instanceof Option) {
            return $result->map(self::receiptOf(...));
        }

        if (is_array($result)) {
            return array_map(self::receiptOf(...), $result);
        }

        return DomainModel::sentValueOf($result);
    }

    /**
     * Runs the command in one database transaction, with the collected messages kept in the outbox in it, dropping them
     * when it fails.
     *
     * @param  Command<*>  $command
     * @param  list<StagedData>  $staged
     * @return array{mixed, array<int, string>} what the handler gave back, and the id of each kept message by its place
     */
    private function runInTransaction(Command $command, array $staged): array
    {
        $this->running = new Some($command);

        // Nothing is locked before it is written. Two commands that change what the other read cannot both commit: the
        // database refuses one of them as it writes, and that one is done again.
        $level = $this->levelOf($command);

        $outliving = [];

        try {
            return retry(
                self::ATTEMPT_LIMIT,
                $this->database->transactionAgainst($level, $this->attempt($command, $staged, ...), ...),
                $this->prepareNext(...),
                $this->isDoneAgain(...),
            );
        } catch (Throwable $failure) {
            $outliving = $this->messages->outliving();

            $this->messages->clear();

            throw self::causeOf($failure);
        } finally {
            $this->running = new None();

            $this->sendOutliving($outliving);
        }
    }

    /**
     * Notes that the command is done again, and gives for how many milliseconds it rests before that.
     */
    private function prepareNext(int $attempt): int
    {
        $this->recorder->doneAgain();

        return self::pauseAfter($attempt);
    }

    /**
     * Sends what outlives the failed command; a failure of one is reported, so the command's own comes through.
     *
     * @param  list<OutlivesRefusal>  $messages
     */
    private function sendOutliving(array $messages): void
    {
        foreach ($messages as $message) {
            rescue(fn () => $this->sendLoaded($message));
        }
    }

    /**
     * Runs the command once in the transaction that is open, from the beginning: what an earlier try collected goes.
     *
     * @param  Command<*>  $command
     * @param  list<StagedData>  $staged
     * @return array{mixed, array<int, string>}
     */
    private function attempt(Command $command, array $staged): array
    {
        $this->messages->clear();

        $this->messages->open();

        try {
            $result = $this->sendThroughMiddleware($command, $staged);
        } catch (PDOException $failure) {
            if (self::isMetByAnother($failure)) {
                throw new DeadlockException($failure->getMessage(), self::DONE_AGAIN_CODE, $failure);
            }

            throw $failure;
        }

        return [$result, $this->outbox->keep($this->messages->pending())];
    }

    /**
     * What the database holds the command against: every row it read, or only those it changes.
     *
     * @param  Command<*>  $command
     * @return IsolationLevel
     */
    private function levelOf(Command $command): IsolationLevel
    {
        if ($this->reflectors->make($command)->hasAttribute(ChangesOwnRows::class)) {
            return IsolationLevel::RowsChanged;
        }

        return IsolationLevel::RowsRead;
    }

    /**
     * Whether the command is done again: it met another, and no transaction around it is lost with it.
     */
    private function isDoneAgain(Throwable $failure): bool
    {
        return $failure instanceof PDOException
            && self::isMetByAnother($failure)
            && $this->database->transactionLevel() === 0;
    }

    /**
     * For how many milliseconds the command rests before it is done again, a little longer each time and never as long as
     * another one, so those that met do not meet again.
     */
    private static function pauseAfter(int $attempt): int
    {
        return random_int(1, 2 ** min($attempt, self::PAUSE_POWER_LIMIT));
    }

    /**
     * Whether the failure is a conflict with another transaction, after which the whole command is done again.
     */
    public static function isConflict(Throwable $failure): bool
    {
        // Laravel no longer goes back to the savepoint after a deadlock, whatever caused it.
        return $failure instanceof DeadlockException
            || ($failure instanceof PDOException && self::isMetByAnother($failure));
    }

    /**
     * Whether the command failed on what another did meanwhile: it changed what this one read, added the same row, such
     * as a message with that number, or each waited for a row of the other.
     */
    private static function isMetByAnother(PDOException $failure): bool
    {
        $cause = self::causeOf($failure);

        return $cause instanceof UniqueConstraintViolationException
            || in_array((string) $cause->getCode(), self::MET_CODES, true);
    }

    /**
     * The failure itself, out of those Laravel wraps around it in a transaction inside another.
     */
    private static function causeOf(Throwable $failure): Throwable
    {
        $cause = $failure;

        while ($cause instanceof DeadlockException && $cause->getPrevious() !== null) {
            $cause = $cause->getPrevious();
        }

        return $cause;
    }

    /**
     * Passes the command through the middleware to its handler.
     *
     * @param  Command<*>  $command
     * @param  list<StagedData>  $staged
     * @return mixed
     */
    private function sendThroughMiddleware(Command $command, array $staged): mixed
    {
        $handler = $this->handlers->handlerOf($command::class);
        $call = new CommandCall($command, $handler, staged: $staged);

        return new Pipeline($this->container)
            ->send($call)
            ->through($this->middleware)
            ->then($this->callHandler(...));
    }

    /**
     * Runs the command's handler with its resolved arguments and sends the messages it yields.
     */
    private function callHandler(CommandCall $call): mixed
    {
        $handler = $this->container->make($call->handler);
        $result = $handler->handle(...$call->arguments);

        if (! $result instanceof Generator) {
            return $result;
        }

        while ($result->valid()) {
            $yielded = $result->current();

            if ($yielded instanceof AtomicCommandBatch) {
                $result->send($this->runAtomic($yielded->steps));

                continue;
            }

            $this->messages->collect($yielded);

            $result->next();
        }

        return $result->getReturn();
    }

    /**
     * Runs each command the steps yield now, in the running transaction, and sends its answer back to the steps; any
     * other message is sent after the commit. Gives back what the steps return, or else the last command's answer.
     *
     * @param  Generator<int, BusMessage, mixed, mixed>  $steps
     * @return mixed
     */
    private function runAtomic(Generator $steps): mixed
    {
        $response = null;

        while ($steps->valid()) {
            $yielded = $steps->current();

            if ($yielded instanceof Command) {
                $response = $this->runNow($yielded);

                $steps->send($response);

                continue;
            }

            $this->messages->collect($yielded);

            $steps->next();
        }

        return $steps->getReturn() ?? $response;
    }

    /**
     * Runs a command dispatched while another runs, at once in its transaction; refused unless the running one is
     * marked Atomic.
     */
    private function runInside(Command $running, Command $command): mixed
    {
        if (! $this->reflectors->make($running)->hasAttribute(Atomic::class)) {
            throw NestedCommandRefused::for($command::class, $running::class);
        }

        return $this->runNow($command);
    }

    /**
     * Runs a command through the middleware to its handler, in the running transaction. What one that completes the
     * running one collects goes before what was collected for that one.
     */
    private function runNow(Command $command): mixed
    {
        return $this->recorder->duringPart($command, fn (): mixed => $this->runInTransactionOfAnother($command));
    }

    /**
     * Runs the command with what it staged in the transaction that is open.
     */
    private function runInTransactionOfAnother(Command $command): mixed
    {
        $staged = $this->stage($command);

        if ($command instanceof CompletingCommand) {
            $result = $this->messages->collectAhead(fn (): mixed => $this->sendThroughMiddleware($command, $staged));
        } else {
            $result = $this->sendThroughMiddleware($command, $staged);
        }

        return self::receiptOf($result);
    }

    /**
     * Sends the message on while its domain is loaded.
     */
    private function sendLoaded(BusMessage $message): void
    {
        if ($this->domains->loads($message::class)) {
            $this->send($message);
        }
    }

    /**
     * Sends a message a command left unsent, as the outbox found it.
     */
    public function sendLeft(BusMessage $message): void
    {
        $this->displays->attempt($message::class, fn () => $this->sendLoaded($message));
    }

    /**
     * Sends a message on: a command to the bus, a job to the jobs, any other as an event.
     */
    private function send(BusMessage $message): void
    {
        match (true) {
            $message instanceof Command => $this->run($message),
            $message instanceof ShouldQueue, $message instanceof Contracts\Job => $this->sendJob($message),
            default => $this->events->dispatch($message),
        };
    }

    /**
     * Queues the job, or runs it at once when it is none for the queue.
     */
    private function sendJob(BusMessage $job): void
    {
        $this->recorder->during($job, function () use ($job): void {
            if ($job instanceof ShouldQueue) {
                $this->jobs->dispatch($job);
            } else {
                $this->runAsJob($job);
            }
        });
    }

    /**
     * Runs a job that is not queued, counted among the jobs that run.
     */
    private function runAsJob(BusMessage $job): void
    {
        $running = $this->container->make(RunningJobs::class);

        $running->begin();

        try {
            $this->jobs->dispatch($job);
        } finally {
            $running->end();
        }
    }

    /**
     * What the handler staged ahead, when it stages data.
     *
     * @param  object  $handler
     * @param  Command  $command
     * @return list<mixed>
     */
    private function stagedData(object $handler, Command $command): array
    {
        if (! $handler instanceof StagesData) {
            return [];
        }

        return [$handler->stagedFor($this->boundFor($command))];
    }
}
