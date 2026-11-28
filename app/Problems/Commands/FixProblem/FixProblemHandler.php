<?php

declare(strict_types=1);

namespace App\Problems\Commands\FixProblem;

use App\Bus\Contracts\CommandHandler;
use App\Problems\ProblemRepairs;
use Carbon\CarbonImmutable;

/**
 * Claims the one queued repair the command names.
 */
final readonly class FixProblemHandler implements CommandHandler
{
    public function __construct(private ProblemRepairs $repairs) {}

    public function handle(FixProblemCommand $command): void
    {
        $this->repairs->claim($command->problemId, $command->intentKey, CarbonImmutable::now());
    }
}
