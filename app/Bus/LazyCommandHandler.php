<?php

declare(strict_types=1);

namespace App\Bus;

use App\Actors\Contracts\CurrentActor;
use App\Bus\Contracts\Command;
use App\Bus\Results\HandlerResult;
use App\Bus\Results\ResultFrameFactory;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Contracts\Container\Container;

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
        $target = $this->container->make(CommandTargetAuthorizer::class)->targetFor($command);
        $signedIn = $this->container->make(CurrentActor::class);
        $context = ResolverContext::signedIn($signedIn, ['command' => $command]);
        $readers = ResolverFactory::readersFor($this->handler, $context);
        $handler = $this->container->makeWith($this->handler, $readers);

        // Resolved here, not in the bus: the frames' child commands run through the bus again.
        $frame = $this->container->make(ResultFrameFactory::class)->forHandler($handler);

        return HandlerResult::drive($frame, $handler->handle($command, ...$target));
    }
}
