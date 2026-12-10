<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Middleware;

use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\Contracts\CommandMiddleware;
use App\Deprecated\Bus\Dtos\CommandOutcome;
use App\Deprecated\Bus\Dtos\CommandTransactionRun;
use App\Deprecated\Bus\Pipelines\RunCommandTransactionPipeline;
use App\Deprecated\Bus\Pipelines\Support\PipelineRunner;
use App\Deprecated\Bus\Transaction;
use Closure;

/**
 * The one place a command transaction starts: each command runs through the command transaction pipeline, which
 * joins a transaction already open or begins its own, retried on a conflict.
 *
 * @deprecated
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
