<?php

declare(strict_types=1);

namespace App\Docker;

use App\Bus\Effects\CurrentEffectStack;
use App\Bus\Effects\EffectStack;
use App\Bus\Effects\SettleEffect;
use App\Bus\Enums\EffectOutcome;
use App\Bus\Pipelines\Support\PipelineRunner;
use App\Docker\Dtos\Container;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Pipelines\StartContainerPipeline;
use Closure;

/**
 * Starts containers through the start pipeline under an undo stack of its own, so it needs no command around it: a
 * kept container stays once it started and is undone when its start fails; a temporary one is always undone after its
 * work, which stops and removes it.
 */
final readonly class ContainerStarter
{
    public function __construct(
        private PipelineRunner $pipelines,
        private CurrentEffectStack $effects,
        private SettleEffect $settlement,
    ) {}

    /**
     * Starts a container that stays, such as a work or sign-in container; a start that fails is undone.
     */
    public function start(ContainerStart $start): Container
    {
        $stack = new EffectStack();
        $outcome = EffectOutcome::RolledBack;

        try {
            $container = $this->effects->within($stack, self::admit(...), fn () => $this->started($start));
            $outcome = EffectOutcome::Committed;

            return $container;
        } finally {
            $this->settlement->run($stack, $outcome);
        }
    }

    /**
     * Runs a container only for the work, such as a clone or a probe, and undoes its start after the work.
     *
     * @template TResult
     *
     * @param  Closure(Container): TResult  $work
     * @return TResult
     */
    public function runTemporary(ContainerStart $start, Closure $work): mixed
    {
        $stack = new EffectStack();

        try {
            return $this->effects->within($stack, self::admit(...), fn () => $work($this->started($start)));
        } finally {
            $this->settlement->run($stack, EffectOutcome::RolledBack);
        }
    }

    private function started(ContainerStart $start): Container
    {
        return $this->pipelines->run(StartContainerPipeline::class, $start, Container::class);
    }

    /**
     * Every step may start an effect here: no transaction is open around a temporary container.
     */
    private static function admit(string $step): void {}
}
