<?php

declare(strict_types=1);

namespace Tests\Support\Seeding;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\CommittedListenerFailureReporter;
use App\Bus\JournalCommandDispatcher;
use App\Bus\RequestKey;
use Closure;
use Illuminate\Support\Str;
use PhpOption\Option;
use PHPUnit\Framework\Assert;
use Tests\Fixtures\Agents\TestStart;
use Tests\Support\Bus\CommandAllowance;
use Tests\Support\Bus\RecordedListenerFailureSink;

/**
 * How the journal fixture sends a command: on the bus as the actor in place, keyed or not, or as the journal itself
 * under a named work; each gives the command's own result back and leaves the actor in place selected.
 */
trait RunsCommands
{
    /**
     * Runs the command as the actor in place under a request key of its own, or the one given to send it again, and
     * forgets the key afterwards, as the web's middleware does after each request.
     *
     * @template TResult
     *
     * @param  Command<TResult>  $command
     * @return Option<TResult>
     */
    public function run(Command $command, string|null $requestKey = null): Option
    {
        return $this->app->make(RequestKey::class)->within(
            $requestKey ?? (string) Str::ulid(),
            fn (): mixed => $this->refusingOutsideWrites(fn (): mixed => $this->app->make(CommandBus::class)->run($command)),
        );
    }

    /**
     * Runs the work as the actor in place under one request key of its own, as a request that calls a service which
     * sends its commands does, and forgets the key afterwards.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function keyed(Closure $work): mixed
    {
        return $this->app->make(RequestKey::class)->within((string) Str::ulid(), $work);
    }

    /**
     * Runs the command as the actor in place with no request key at all.
     *
     * @template TResult
     *
     * @param  Command<TResult>  $command
     * @return Option<TResult>
     */
    public function runUnkeyed(Command $command): Option
    {
        return $this->refusingOutsideWrites(fn (): mixed => $this->app->make(CommandBus::class)->run($command));
    }

    /**
     * Runs the command unkeyed as the agent and session of a start the test made itself.
     *
     * @template TResult
     *
     * @param  Command<TResult>  $command
     * @return Option<TResult>
     */
    public function runAsStart(TestStart $start, Command $command): Option
    {
        $this->requests->asAgent($start->agent->id, $start->session->id);

        return $this->runUnkeyed($command);
    }

    /**
     * Runs the command as the journal itself does under the named work, as a job or a listener runs it, and puts the
     * actor in place back afterwards.
     *
     * @template TResult
     *
     * @param  Command<TResult>  $command
     * @return Option<TResult>
     */
    public function runAsJournal(string $work, Command $command): Option
    {
        $journal = $this->app->make(JournalCommandDispatcher::class);

        try {
            return $this->refusingOutsideWrites(fn (): Option => $journal->run($work, $command));
        } finally {
            $this->requests->reselect();
        }
    }

    /**
     * The test expects the listener, its class or the closure itself, to fail this many times on committed facts: each
     * failure is reported and the test goes on.
     *
     * @param  class-string|Closure  $listener
     */
    public function expectListenerFailure(string|Closure $listener, int $times = 1): self
    {
        $failures = $this->app->make(CommittedListenerFailureReporter::class);
        Assert::assertInstanceOf(RecordedListenerFailureSink::class, $failures);
        $failures->expect($listener, $times);

        return $this;
    }

    /**
     * Runs the command as the journal's own test work on a request of its own: the scoped instances are forgotten
     * before and after it, so neither the last request nor the next one shares its actor, and the actor the journal had
     * in place comes back.
     *
     * @template TResult
     *
     * @param  Command<TResult>  $command
     * @return Option<TResult>
     */
    public function asSystem(Command $command): Option
    {
        $this->app->forgetScopedInstances();

        try {
            return $this->refusingOutsideWrites(
                fn (): mixed => $this->app->make(JournalCommandDispatcher::class)->run('test', $command),
            );
        } finally {
            $this->app->forgetScopedInstances();
            $this->requests->reselect();
        }
    }

    /**
     * Runs the command as the owner of the journal under a new request key, as a fixture arranges, and puts the
     * selection back after.
     *
     * @template TResult
     *
     * @param  Command<TResult>  $command
     * @return TResult
     */
    /**
     * Reads something as the signed-in owner, such as a page built for its viewer, and acts as before after.
     *
     * @template T
     *
     * @param  Closure(): T  $read
     * @return T
     */
    public function asOwnerReading(Closure $read): mixed
    {
        $owner = $this->ownerUser();

        return $this->requests->during(fn () => $this->requests->asUser($owner), $read);
    }

    /**
     * @template TResult
     *
     * @param  Command<TResult>  $command
     * @return Option<TResult>
     */
    public function asOwner(Command $command): Option
    {
        $owner = $this->ownerUser();

        return $this->requests->during(fn () => $this->requests->asUser($owner), fn () => $this->run($command));
    }

    /**
     * Runs the work as the running app does, where a write outside a command is refused.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    private function refusingOutsideWrites(Closure $work): mixed
    {
        return $this->app->make(CommandAllowance::class)->forbidDuring($work);
    }
}
