<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\HandInReport;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Attributes\Atomic;
use Domain\Documents\Commands\DocumentCommand;
use Domain\Documents\Data\HandInReportData;

/**
 * Hands in the report of an agent on its work to the chat it works for.
 */
#[Atomic]
final readonly class HandInReportCommand extends DocumentCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public HandInReportData $data,
    ) {}
}
