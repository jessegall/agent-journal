<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Access\Dtos\FrameGrant;
use App\Bus\CommandEntrance;
use App\Bus\Enums\CommandEntry;
use App\States\Data\StackTarget;
use App\States\Engine\Engine\EngineAccess;
use App\States\Engine\Engine\EnginePass;
use App\States\StackTransaction;
use Closure;

/**
 * Runs test work as an engine handler would: in an engine pass, with a frame grant for one target, in a transaction.
 */
trait RunsAsEngine
{
    /**
     * Runs the work as a tick's own work: in an engine pass, with the frame granted and the application's entrance
     * opened for its commands.
     *
     * @param  Closure(): void  $work
     */
    private function asEngineFor(StackTarget $target, Closure $work): void
    {
        $this->app->make(EnginePass::class)->run(function () use ($target, $work): void {
            $tickWork = fn (): mixed => $this->app->make(StackTransaction::class)->run($work);
            $this->app->make(EngineAccess::class)->withinGrant(
                new FrameGrant($target, 'frame-of-the-tick'),
                fn () => $this->app->make(CommandEntrance::class)->through(CommandEntry::Application, $tickWork),
            );
        });
    }
}
