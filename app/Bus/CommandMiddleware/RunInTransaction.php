<?php

declare(strict_types=1);

namespace App\Bus\CommandMiddleware;

use App\Bus\CommandCall;
use App\Bus\Contracts\CommandMiddleware;
use App\Bus\Data\CommandOutcome;
use App\Bus\Data\CommandTransactionRun;
use App\Bus\Pipelines\RunCommandTransactionPipeline;
use App\Bus\Transaction;
use App\Support\Pipelines\Support\PipelineRunner;
use Closure;

/**
 * The one place a command transaction starts: each command runs through the command transaction pipeline, which
 * joins a transaction already open or begins its own, retried on a conflict.
 */
final readonly class RunInTransaction implements CommandMiddleware
{
    public function __construct(private PipelineRunner $pipelines, private Transaction $transaction) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        $run = CommandTransactionRun::of($call, fn () => $next($call), $this->transaction->isOpen());

        return $this->pipelines->run(RunCommandTransactionPipeline::class, $run, CommandOutcome::class)->reply;
    }
}
