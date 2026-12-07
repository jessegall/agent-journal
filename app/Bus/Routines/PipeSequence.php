<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Contracts\PipelineRoutine;
use App\Bus\Routines\Exceptions\RoutineSignatureInvalid;
use App\Support\Reflection\Contracts\ReflectorFactory;
use Generator;
use Illuminate\Container\Container;

final readonly class PipeSequence
{
    private function __construct(
        private PipelineRoutine&Routine $routine,
        private Container $container,
        private ReflectorFactory $reflection,
    ) {}

    public static function for(PipelineRoutine&Routine $routine): self
    {
        $container = Container::getInstance();
        $reflection = $container->make(ReflectorFactory::class);

        return new self($routine, $container, $reflection);
    }

    /**
     * @return Generator<int, mixed, mixed, mixed>
     */
    public function run(mixed $input): Generator
    {
        $pipes = $this->routine::pipes();

        return yield from $this->carry($pipes, $input);
    }

    /**
     * @param  list<class-string|Flow>  $pipes
     * @return Generator<int, mixed, mixed, mixed>
     */
    public function carry(array $pipes, mixed $input): Generator
    {
        $carried = $input;

        foreach ($pipes as $pipe) {
            $steps = $this->steps($pipe, $carried);

            $carried = yield from $steps;
        }

        return $carried;
    }

    /**
     * @param  class-string|Flow  $pipe
     * @return Generator<int, mixed, mixed, mixed>
     */
    private function steps(string|Flow $pipe, mixed $input): Generator
    {
        if ($this->isFlow($pipe)) {
            return $pipe->run($this, $input);
        }

        $leaf = $this->container->makeWith($pipe, ['routine' => $this->routine]);
        $method = $this->reflection->make($pipe)->method('handle');
        $steps = $method->invokeOn($leaf, $input);

        if (! $this->isGenerator($steps)) {
            throw RoutineSignatureInvalid::forMethod($pipe, 'handle');
        }

        return $steps;
    }

    /** @phpstan-assert-if-true Flow $pipe */
    private function isFlow(string|Flow $pipe): bool
    {
        return $pipe instanceof Flow;
    }

    /**
     * @phpstan-assert-if-true Generator $steps
     *
     * @phpstan-assert-if-false !\Generator $steps
     */
    private function isGenerator(mixed $steps): bool
    {
        return $steps instanceof Generator;
    }
}
