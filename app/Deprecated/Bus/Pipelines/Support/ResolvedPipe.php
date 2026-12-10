<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Pipelines\Support;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Bus\Pipelines\Exceptions\NotAPipelineStep;
use App\Deprecated\Bus\Pipelines\Exceptions\StepOutOfOrder;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\Exceptions\ClassMissing;
use App\Engine\Reflection\Reflector;
use Closure;
use App\Deprecated\Bus\Pipelines\Support\PipeSignature;
use App\Deprecated\Bus\Pipelines\Support\PipelineContext;

/**
 * A pipe of a resolved pipeline, with how its handle method is called, read once by reflection: with the carried
 * value or the context, and with or without the rest of the pipeline as $next.
 *
 * @deprecated
 */
final readonly class ResolvedPipe
{
    /**
     * @param  Reflector<object>|null  $takes  the value class handle takes, or null when it takes the context or any object
     */
    private function __construct(
        private Pipe $pipe,
        private Reflector|null $takes,
        private PipeSignature $signature,
    ) {}

    /**
     * @throws NotAPipelineStep when a pipeline lists a class that is no pipe
     * @throws ClassMissing when handle takes a class no autoloader can load
     */
    public static function of(object $pipe): self
    {
        if (! self::isPipe($pipe)) {
            throw NotAPipelineStep::named($pipe::class);
        }

        $signature = PipeSignature::of($pipe::class);
        $type = $signature->takes->filter(fn (DeclaredType $declared) => $declared->namesClass());

        if ($type->isEmpty()) {
            return new self($pipe, null, $signature);
        }

        $takes = Reflector::find($type->get()->name())->getOrThrow(ClassMissing::for($type->get()->name()));

        return new self($pipe, $takes, $signature);
    }

    /**
     * Hands the carried value, or its context, to the pipe. A pipe that takes $next is handed the rest of the pipeline
     * and returns the pipeline's output; any other returns the value the rest of the pipeline is run on.
     *
     * @param  Closure(object): object  $next
     *
     * @throws StepOutOfOrder when the pipe takes another value
     */
    public function handle(object $carried, Closure $next): object
    {
        if ($this->hasIncompatibleValue($carried)) {
            throw StepOutOfOrder::handing($this->pipe::class, $carried);
        }

        $argument = $this->argument($carried);

        if ($this->takesContinuation()) {
            return $this->pipe->handle($argument, $next);
        }

        return $next($this->pipe->handle($argument));
    }

    private function argument(object $carried): object
    {
        if (! $this->takesContext()) {
            return $carried;
        }

        return new PipelineContext($carried);
    }

    /** @phpstan-assert-if-true Pipe $pipe */
    private static function isPipe(object $pipe): bool
    {
        return $pipe instanceof Pipe;
    }

    /** @phpstan-assert-if-true !=null $this->takes */
    private function hasIncompatibleValue(object $carried): bool
    {
        return $this->takes !== null && $this->takes->not()->isInstance($carried);
    }

    private function takesContinuation(): bool
    {
        return (bool) ($this->signature->takesNext);
    }

    private function takesContext(): bool
    {
        return (bool) ($this->signature->takesContext);
    }
}
