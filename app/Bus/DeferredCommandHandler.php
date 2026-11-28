<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Answers\AnswerFrames;
use App\Bus\Answers\HandlerAnswer;
use App\Bus\Contracts\Command;
use Illuminate\Contracts\Container\Container;

/**
 * Builds a command's handler only when the command reaches it, after every middleware let it through, so a refused
 * command never constructs its handler; it drives the handler's return or generator through its answer frame, so the
 * receipt and the caller see the public value.
 */
final readonly class DeferredCommandHandler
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
        $subject = $this->container->make(CommandSubjects::class)->subjectFor($command);
        $handler = $this->container->make($this->handler);

        // Resolved here, not in the bus: the frames' child commands run through the bus again.
        $frame = $this->container->make(AnswerFrames::class)->forHandler($handler);

        return HandlerAnswer::drive($frame, $handler->handle($command, ...$subject));
    }
}
