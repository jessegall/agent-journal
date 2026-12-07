<?php

declare(strict_types=1);

namespace App\Bus;

use App\Actors\Contracts\CurrentActor;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\ContinuesGracefully;
use App\Bus\Results\HandlerResult;
use App\Bus\Results\ResultFrameFactory;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\Contracts\Identifiable;
use App\Support\Resolver\Contracts\Resolver;
use App\Support\Resolver\LoadUsageLog;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverContextStack;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Eloquent\Model;
use PhpOption\None;
use PhpOption\Option;
use Psr\Log\LoggerInterface;

/**
 * Builds a command's handler only when the command reaches it, after every middleware let it through, so a refused
 * command never constructs its handler; it drives the handler's return or generator through its answer frame, so the
 * receipt and the caller see the public value.
 */
final readonly class LazyCommandHandler
{
    /**
     * @param  class-string  $handler
     */
    public function __construct(private Container $container, private string $handler) {}

    /**
     * @param  Command<mixed>  $command
     */
    public function handle(Command $command): mixed
    {
        $signedIn = $this->container->make(CurrentActor::class);
        $context = ResolverContext::signedIn($signedIn, ['command' => $command]);
        $contexts = $this->container->make(ResolverContextStack::class);

        return $contexts->within($context, fn (): mixed => $this->run($command, $context));
    }

    /**
     * Builds the handler with its readers in the command's context, skips it when a record it may skip on is missing,
     * and drives what it answers.
     *
     * @param  Command<mixed>  $command
     */
    private function run(Command $command, ResolverContext $context): mixed
    {
        $readers = ResolverFactory::readersFor($this->handler, $context);
        $handler = $this->container->makeWith($this->handler, $readers);

        // Resolved here, not in the bus: the frames' child commands run through the bus again.
        $frame = $this->container->make(ResultFrameFactory::class)->forHandler($handler);

        $missing = $this->missingRecordOf($handler, $readers);

        // A handler that continues gracefully is not run without a record it must find: it answers nothing.
        if ($missing->isDefined()) {
            $skipped = [
                'handler' => $this->handler,
                'record' => $missing->get(),
            ];

            $this->container->make(LoggerInterface::class)->info('A handler was skipped: its record is missing.', $skipped);

            return HandlerResult::drive($frame, null);
        }

        $this->container->make(CommandAuthorizer::class)->authorizeRecord($command, $this->handler, $readers);
        $returned = $handler->handle($command);
        $result = HandlerResult::drive($frame, $returned);
        $this->container->make(LoadUsageLog::class)->record($this->handler, $readers);

        return self::resultOf($result);
    }

    /**
     * What leaves the bus for a handler's answer: a record it returned leaves as its identity, so a caller and a
     * stored receipt hold a small value and never a model; anything else leaves as it is.
     */
    private static function resultOf(mixed $result): mixed
    {
        if (self::isOption($result)) {
            return $result->map(self::resultOf(...));
        }

        if (self::hasModelIdentity($result)) {
            return RecordIdentity::of($result);
        }

        return $result;
    }

    /**
     * The model of a record the handler may skip on that is missing; none for a handler that skips on nothing.
     *
     * @param  array<string, Resolver<mixed>>  $readers
     * @return Option<class-string<Model>>
     */
    private function missingRecordOf(object $handler, array $readers): Option
    {
        if (! $this->isContinuesGracefully($handler)) {
            return None::create();
        }

        return ResolverFactory::missingRecordOf($this->handler, $readers);
    }

    /** @phpstan-assert-if-true Option<*> $result */
    private static function isOption(mixed $result): bool
    {
        return $result instanceof Option;
    }

    /** @phpstan-assert-if-true ContinuesGracefully $handler */
    private function isContinuesGracefully(object $handler): bool
    {
        return $handler instanceof ContinuesGracefully;
    }

    /** @phpstan-assert-if-true =\Illuminate\Database\Eloquent\Model $result */
    private static function hasModelIdentity(mixed $result): bool
    {
        return $result instanceof Model && $result instanceof Identifiable;
    }
}
