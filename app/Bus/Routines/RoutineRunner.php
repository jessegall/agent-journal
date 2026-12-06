<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\AdvisoryLock;
use App\Bus\Routines\Exceptions\RoutineHistoryMismatch;
use App\Bus\Routines\Exceptions\RoutineRunMissing;
use App\Bus\Routines\Models\RoutineRun;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Closure;
use Generator;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\DatabaseManager;
use Spatie\LaravelData\Data;
use Throwable;

final readonly class RoutineRunner
{
    public function __construct(
        private Container $container,
        private AdvisoryLock $lock,
        private DatabaseManager $databases,
        private RoutineRegistry $registry,
        private RoutinePayload $payload,
        private RoutineHistory $history,
        private ActionDispatcher $actions,
    ) {}

    public function resume(string $id): void
    {
        $key = 'routine/'.$id;
        $this->lock->runIfFree($key, fn () => $this->resumeLocked(new RunId($id)));
    }

    private function resumeLocked(RunId $id): void
    {
        $context = ResolverContext::of(['run' => $id]);
        $claim = ResolverFactory::build(ClaimRoutineRun::class, $context);
        $claimed = $this->databases->connection()->transaction($claim->claim(...));

        if ($claimed->isEmpty()) {
            return;
        }

        $run = $claimed->get();
        $definition = $this->registry->definition($run->routineType());
        $routine = $this->container->make($definition->routine);
        $input = $this->payload->routineInput($definition, $run->input);

        $declaration = Reflector::of($definition->routine);

        if (! $declaration->hasPublicInstanceMethod('run')) {
            throw RoutineRunMissing::forClass($definition->routine);
        }

        try {
            $method = $declaration->method('run');
            $this->advance($run, $definition, $method->closureOn($routine), $input);
        } catch (RoutineHistoryMismatch $failure) {
            $this->history->block($run, $failure);
        }
    }

    private function advance(RoutineRun $run, RoutineDefinition $definition, Closure $start, Data $input): void
    {
        $position = new HistoryPosition($run->id, HistoryPosition::MAIN, 0);

        try {
            $steps = $this->start($start, $input);
            $hasStep = $steps->valid();
        } catch (Throwable) {
            $this->history->fail($run, $position);

            return;
        }

        while ($hasStep) {
            $action = $steps->current();
            $request = $this->actions->describe($action);
            $entry = $this->history->matchOrAppend($position, $request);
            $result = $this->actions->advance($run, $entry, $action);
            $position = new HistoryPosition($run->id, HistoryPosition::MAIN, $position->position + 1);

            try {
                $steps->send($result);
            } catch (Throwable) {
                $this->history->fail($run, $position);

                return;
            }

            $hasStep = $steps->valid();
        }

        $result = $this->payload->freeze($definition->output, $definition->type->version, $steps->getReturn());
        $this->history->finish($run, $position, $result);
    }

    /**
     * @return Generator<int, Action, mixed, mixed>
     */
    private function start(Closure $start, Data $input): Generator
    {
        $steps = $start($input);

        if (! $steps instanceof Generator) {
            throw RoutineRunMissing::forClass($start::class);
        }

        return $steps;
    }
}
