<?php

declare(strict_types=1);

namespace App\Bus\Pipelines\Support;

use App\Bus\Contracts\Pipe;
use App\Bus\Effects\CurrentEffectStack;
use App\Bus\Effects\Exceptions\EffectRefused;
use App\Bus\Pipelines\Exceptions\NotAPipelineStep;
use App\Bus\Pipelines\Exceptions\StepOutOfOrder;
use App\Support\Reflection\Contracts\ReflectorFactory;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\Exceptions\ClassMissing;
use App\Support\Reflection\Reflector;
use Closure;
use Generator;
use Illuminate\Container\Container;

/**
 * A pipe of a resolved pipeline, with how its handle method is called, read once by reflection: with the carried
 * value or the context, and with or without the rest of the pipeline as $next.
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

        if ($this->signature->yields !== null) {
            return $next($this->acquire($argument, $this->signature->yields));
        }

        if ($this->takesContinuation()) {
            $continuation = new EffectContinuation($next);

            return $this->pipe->handle($argument, $continuation->run(...));
        }

        return $next($this->pipe->handle($argument));
    }

    /** @param class-string $type */
    private function acquire(object $argument, string $type): object
    {
        $container = Container::getInstance();
        $effects = $container->make(CurrentEffectStack::class);
        $step = $this->pipe::class;
        $value = $effects->acquire($step, fn () => $this->generator($argument));

        if (! $container->make(ReflectorFactory::class)->make($type)->isInstance($value)) {
            $failure = EffectRefused::for($step, 'the yielded value does not match the declared type');
            self::poisonOwner($effects, $failure);

            throw $failure;
        }

        return $value;
    }

    /** @return Generator<mixed, mixed, mixed, mixed> */
    private function generator(object $argument): Generator
    {
        $generator = $this->pipe->handle($argument);
        assert($generator instanceof Generator);

        return $generator;
    }

    private function argument(object $carried): object
    {
        if (! $this->takesContext()) {
            return $carried;
        }

        return new PipelineContext($carried);
    }

    private static function poisonOwner(CurrentEffectStack $effects, EffectRefused $failure): void
    {
        $owner = $effects->owner();

        if ($owner !== null) {
            $owner->poison($failure);
        }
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
