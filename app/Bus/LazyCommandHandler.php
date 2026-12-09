<?php

declare(strict_types=1);

namespace App\Bus;

use App\Actors\Contracts\CurrentActor;
use App\Bus\Attributes\HoldsFacts;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandFactCollector;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\ContinuesGracefully;
use App\Bus\Exceptions\CommandDeclarationInvalid;
use App\Bus\Pipes\ValidateCommandHandler;
use App\Bus\Results\HandlerResult;
use App\Bus\Results\ResultFrame;
use App\Bus\Results\ResultFrameFactory;
use App\Domains\DependedDomainValidator;
use App\Models\Support\Contracts\Identifiable;
use App\Support\CommandRegistry;
use App\Support\Data\RecordIdentity;
use App\Support\Reflection\Contracts\ReflectorFactory;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\Resolver;
use App\Support\Resolver\LoadUsageLog;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverContextStack;
use App\Support\Resolver\ResolverFactory;
use Closure;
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
    public function __construct(
        private Container $container,
        private ReflectorFactory $reflectors,
        private string $handler,
    ) {}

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
        $handler = $this->resolveHandler($command, $handler);
        $handlerClass = $handler::class;

        if ($this->isMadeByFactory($handler)) {
            if (! $this->container->make(DependedDomainValidator::class)->isRunnable($handlerClass)) {
                return None::create();
            }

            $readers = $this->readersOn($handler, $context);
        }

        // Resolved here, not in the bus: the frames' child commands run through the bus again.
        $frame = $this->container->make(ResultFrameFactory::class)->forHandler($handler);

        $missing = $this->missingRecordOf($handler, $readers);

        // A handler that continues gracefully is not run without a record it must find: it answers nothing.
        if ($missing->isDefined()) {
            $skipped = [
                'handler' => $handlerClass,
                'record' => $missing->get(),
            ];

            $this->container->make(LoggerInterface::class)->info(
                'A handler was skipped: its record is missing.',
                $skipped,
            );

            return HandlerResult::drive($frame, null);
        }

        $this->container->make(CommandAuthorizer::class)->authorizeRecord($command, $handlerClass, $readers);
        $type = $this->reflectors->make($handler);
        $result = $this->driven($type, $frame, $handler, $command);
        $this->container->make(LoadUsageLog::class)->record($handlerClass, $readers);

        return self::resultOf($result);
    }

    /**
     * The handler's answer driven to its end; a handler that holds facts delivers them only once it answered.
     *
     * @param  Reflector<object>  $type
     */
    private function driven(Reflector $type, ResultFrame $frame, object $handler, object $command): mixed
    {
        $handle = $type->method('handle');

        if (! $type->hasAttribute(HoldsFacts::class)) {
            return HandlerResult::drive($frame, $handle->invokeOn($handler, $command));
        }

        return $this->holdingFacts(
            static fn (): mixed => HandlerResult::drive($frame, $handle->invokeOn($handler, $command)),
        );
    }

    /**
     * Drives the handler with the facts it raises held until it returns, then sent to their listeners together.
     *
     * @param  Closure(): mixed  $drive
     */
    private function holdingFacts(Closure $drive): mixed
    {
        return $this->container->make(CommandFactCollector::class)->holdUntilReturn($drive);
    }

    /** @return array<string, Resolver<mixed>> */
    private function readersOn(object $handler, ResolverContext $context): array
    {
        $readers = ResolverFactory::readersFor($handler::class, $context);
        $type = $this->reflectors->make($handler);

        foreach (array_keys($readers) as $name) {
            $reader = $type->property($name)->readFrom($handler);

            if (! $this->isResolver($reader)) {
                throw CommandDeclarationInvalid::for(
                    $handler::class,
                    "its factory did not supply the {$name} resolver",
                );
            }

            $readers[$name] = $reader;
        }

        return $readers;
    }

    /** @phpstan-assert-if-true Resolver<mixed> $reader */
    private function isResolver(mixed $reader): bool
    {
        return $reader instanceof Resolver;
    }

    /** @param Command<mixed> $command */
    private function resolveHandler(Command $command, object $handler): object
    {
        $type = $this->reflectors->make($this->handler);

        if ($type->hasPublicInstanceMethod('handle')) {
            return $handler;
        }

        $resolved = $type->method('__invoke')->invokeOn($handler);

        if (! $this->isCommandHandler($resolved)) {
            throw CommandDeclarationInvalid::for($this->handler, 'its invocation did not return a handler');
        }

        $authorize = $this->container->make(CommandRegistry::class)->authorizeOf($command::class);
        $validator = $this->container->make(ValidateCommandHandler::class);
        $validator->validateHandler($command::class, $resolved::class, $authorize);

        return $resolved;
    }

    private function isMadeByFactory(object $handler): bool
    {
        return $handler::class !== $this->handler;
    }

    /** @phpstan-assert-if-true CommandHandler $handler */
    private function isCommandHandler(mixed $handler): bool
    {
        return $handler instanceof CommandHandler;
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

        return ResolverFactory::missingRecordOf($handler::class, $readers);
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

    /** @phpstan-assert-if-true Model&Identifiable $result */
    private static function hasModelIdentity(mixed $result): bool
    {
        return $result instanceof Model && $result instanceof Identifiable;
    }
}
