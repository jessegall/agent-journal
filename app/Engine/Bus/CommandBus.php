<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus as CommandBusContract;
use App\Engine\Bus\Contracts\CommandMiddleware;
use App\Engine\Bus\Exceptions\NestedCommandRefused;
use App\Engine\Domains\DomainModel;
use Generator;
use Illuminate\Contracts\Bus\Dispatcher as JobDispatcher;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher as EventDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Pipeline\Pipeline;
use Throwable;

/**
 * Runs a command through its middleware to its handler in its own transaction, then, once the transaction has
 * committed, sends in order what the command's models raised and what its handler yielded.
 */
final class CommandBus implements CommandBusContract
{
    private Command|null $running = null;

    /**
     * @param  list<CommandMiddleware>  $middleware  the steps every command passes, in order, as the engine's service
     *                                               provider registers them
     */
    public function __construct(
        private readonly Container $container,
        private readonly HandlerRegistry $handlers,
        private readonly MessageCollector $messages,
        private readonly ConnectionInterface $database,
        private readonly EventDispatcher $events,
        private readonly JobDispatcher $jobs,
        private readonly array $middleware,
    ) {}

    public function dispatchAfterCommit(Command $command): void
    {
        if ($this->running === null) {
            $this->dispatch($command);

            return;
        }

        $this->messages->collect($command);
    }

    /**
     * What the handler gives back: a model as its resource, anything else as it is.
     */
    public function dispatch(Command $command): mixed
    {
        if ($this->running !== null) {
            throw NestedCommandRefused::for($command::class, $this->running::class);
        }

        $result = $this->runInTransaction($command);

        foreach ($this->messages->pullAll() as $message) {
            $this->send($message);
        }

        return self::answerOf($result);
    }

    /**
     * What a command gives back for its handler's result: a model as its resource, anything else as it is.
     */
    private static function answerOf(mixed $result): mixed
    {
        if ($result instanceof DomainModel) {
            return $result->asResource();
        }

        return $result;
    }

    /**
     * Runs the command in one database transaction, dropping the collected messages when it fails.
     */
    private function runInTransaction(Command $command): mixed
    {
        $this->running = $command;

        try {
            return $this->database->transaction(fn (): mixed => $this->sendThroughMiddleware($command));
        } catch (Throwable $failure) {
            $this->messages->clear();

            throw $failure;
        } finally {
            $this->running = null;
        }
    }

    /**
     * Passes the command through the middleware to its handler.
     */
    private function sendThroughMiddleware(Command $command): mixed
    {
        $handler = $this->handlers->handlerOf($command::class);
        $envelope = new CommandEnvelope($command, $handler);

        return new Pipeline($this->container)
            ->send($envelope)
            ->through($this->middleware)
            ->then($this->callHandler(...));
    }

    /**
     * Runs the command's handler with its resolved arguments and sends the messages it yields.
     */
    private function callHandler(CommandEnvelope $envelope): mixed
    {
        $handler = $this->container->make($envelope->handler);
        $result = $handler->handle(...$envelope->arguments);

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
     * other message is sent after the commit. Gives back the last command's answer.
     *
     * @param  Generator<int, BusMessage, mixed, mixed>  $steps
     * @return mixed
     */
    private function runAtomic(Generator $steps): mixed
    {
        $answer = null;

        while ($steps->valid()) {
            $yielded = $steps->current();

            if ($yielded instanceof Command) {
                $answer = $this->runNow($yielded);
                $steps->send($answer);

                continue;
            }

            $this->messages->collect($yielded);
            $steps->next();
        }

        return $answer;
    }

    /**
     * Runs a command of atomic steps through the middleware to its handler, in the running transaction.
     */
    private function runNow(Command $command): mixed
    {
        $result = $this->sendThroughMiddleware($command);

        return self::answerOf($result);
    }

    /**
     * Sends a message on: a command to the bus, a queued one to the jobs, any other as an event.
     */
    private function send(BusMessage $message): void
    {
        match (true) {
            $message instanceof Command => $this->dispatch($message),
            $message instanceof ShouldQueue => $this->jobs->dispatch($message),
            default => $this->events->dispatch($message),
        };
    }
}
