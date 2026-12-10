<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Seeding;

use App\Deprecated\Bus\CommandFrame;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Contracts\CommandEnd;
use App\Deprecated\Bus\LaravelCommandBus;
use App\Deprecated\Bus\RegisteredMiddleware;
use App\Deprecated\States\Engine\Enums\MiddlewareStage;
use App\Deprecated\Support\CommandRegistry;
use PHPUnit\Framework\Assert;
use Tests\Deprecated\Support\Bus\CommandRecorder;
use Tests\Deprecated\Support\Bus\ExpectedCommand;
use Tests\Deprecated\Support\Bus\RecordedCommand;
use Tests\Deprecated\Support\Entries\DeclaredCommandReader;
use Tests\Deprecated\Support\Seeding\Exceptions\FixtureRefused;

/**
 * Commands that end in the test recorder instead of their handlers: what a route, tool or state sent, in order, with the
 * middleware each passed, so a test of an entry point proves what it sent without running what the command does.
 */
trait RecordsCommands
{
    private CommandRecorder|null $recorder = null;

    /**
     * Ends every command of this application in the recorder from now on, until the application is made again.
     */
    public function recordCommands(): self
    {
        $this->recorder = $this->app->make(CommandRecorder::class);
        $this->app->instance(CommandEnd::class, $this->recorder);
        // The request's bus holds the end it was built with, so it is built again with the recorder.
        $this->app->forgetInstance(LaravelCommandBus::class);

        return $this;
    }

    /**
     * The reply the recorder gives each command of the class, a value of the command's own result type.
     *
     * @param  class-string<Command<mixed>>  $command
     */
    public function recorderReply(string $command, mixed $reply): self
    {
        $this->recorderInLocation()->reply($command, $reply);

        return $this;
    }

    /**
     * The reply the recorder gives each command of these classes.
     *
     * @param  array<class-string<Command<mixed>>, mixed>  $replies
     */
    public function recorderReplies(array $replies): self
    {
        foreach ($replies as $command => $reply) {
            $this->recorderReply($command, $reply);
        }

        return $this;
    }

    /**
     * @return list<RecordedCommand>
     */
    public function dispatched(): array
    {
        $bookkeeping = DeclaredCommandReader::ofGlobalMiddleware();
        $recorded = $this->recorderInLocation()->recorded();

        // What the middleware of every request sends for itself is no part of the action under test.
        return array_values(array_filter(
            $recorded,
            static fn (RecordedCommand $command): bool => ! in_array($command->name(), $bookkeeping, true),
        ));
    }

    /**
     * So many commands of the class were recorded, each with every named public property holding exactly its value.
     *
     * @param  class-string<Command<mixed>>  $command
     * @param  array<string, mixed>  $arguments
     */
    public function assertDispatched(string $command, array $arguments = [], int $times = 1): self
    {
        $recorded = array_filter($this->dispatched(), fn (RecordedCommand $recorded) => $recorded->name() === $command);
        Assert::assertCount($times, $recorded, "A different number of {$command} was sent.");

        foreach ($recorded as $one) {
            Assert::assertTrue($one->matches($command, $arguments), "{$command} was sent with other arguments.");
        }

        return $this;
    }

    /**
     * The recorded commands are exactly these, class and arguments, in this order.
     *
     * @param  list<ExpectedCommand>  $expected
     */
    public function assertDispatchedInOrder(array $expected): self
    {
        $recorded = $this->dispatched();
        $commands = array_map(fn (ExpectedCommand $command) => $command->command, $expected);
        $actual = array_map(fn (RecordedCommand $command) => $command->name(), $recorded);
        Assert::assertSame(
            $commands,
            $actual,
            'Other commands were sent, or in another order.',
        );

        foreach ($expected as $position => $command) {
            $condition = $recorded[$position]->matches($command->command, $command->arguments);
            Assert::assertTrue(
                $condition,
                "{$command->command} was sent with other arguments: "
                    .$recorded[$position]->describe(array_keys($command->arguments)),
            );
        }

        return $this;
    }

    /**
     * Each recorded command of the class passed the whole frame: Core's first steps, its module middleware before the
     * transaction, the transaction, Core's inside steps and its module middleware inside.
     *
     * @param  class-string<Command<mixed>>  $command
     */
    public function assertPassedEveryMiddleware(string $command): self
    {
        $expected = [
            ...CommandFrame::FIRST,
            ...$this->moduleMiddlewareOf($command, MiddlewareStage::BeforeTransaction),
            CommandFrame::TRANSACTION,
            ...CommandFrame::INSIDE,
            ...$this->moduleMiddlewareOf($command, MiddlewareStage::InsideTransaction),
        ];

        foreach ($this->dispatched() as $recorded) {
            if ($recorded->name() === $command) {
                Assert::assertSame($expected, $recorded->passedMiddleware, "{$command} skipped middleware of its frame.");
            }
        }

        return $this;
    }

    /**
     * The recorded commands are exactly the expected ones, in order, each through every middleware of its frame; with none
     * expected, nothing was sent.
     *
     * @param  list<ExpectedCommand>  $expected
     */
    public function assertDispatchedExactly(array $expected): self
    {
        $this->assertDispatchedInOrder($expected);

        foreach (array_unique(array_map(fn (RecordedCommand $recorded) => $recorded->name(), $this->dispatched())) as $name) {
            $this->assertPassedEveryMiddleware($name);
        }

        return $this;
    }

    /**
     * Every recorded command is one the sender declares with #[Dispatches].
     *
     * @param  list<class-string<Command<mixed>>>  $declared
     */
    public function assertDispatchedOnlyDeclared(array $declared, string $sender): self
    {
        foreach ($this->dispatched() as $recorded) {
            Assert::assertContains(
                $recorded->name(),
                $declared,
                "{$sender} sent {$recorded->name()}: declare it with #[Dispatches].",
            );
        }

        return $this;
    }

    public function assertNothingDispatched(): self
    {
        Assert::assertSame([], $this->dispatched(), 'A command was sent.');

        return $this;
    }

    private function recorderInLocation(): CommandRecorder
    {
        return $this->recorder ?? throw FixtureRefused::noRecorder();
    }

    /**
     * The module middleware the registry runs on the command in the stage, in its order.
     *
     * @return list<string>
     */
    private function moduleMiddlewareOf(string $command, MiddlewareStage $stage): array
    {
        $middleware = $this->app->make(CommandRegistry::class)->middlewareFor($command);
        $entries = array_filter(
            $middleware,
            fn (RegisteredMiddleware $entry) => $entry->runsIn($stage),
        );

        return array_values(array_map(fn (RegisteredMiddleware $entry) => $entry->middlewareClass(), $entries));
    }
}
