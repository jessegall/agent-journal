<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\ForbidNotesReading;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Plans\Contracts\PlansApi;
use Domain\Plans\PlansDomain;
use Domain\TestExtension\Data\ForbidNotesReadingData;

#[Handles(ForbidNotesReadingCommand::class)]
#[RequiresOptionalDomain(PlansDomain::class)]
final readonly class ForbidNotesReadingHandler extends CommandHandler
{
    public function __construct(private PlansApi $plans) {}

    /**
     * Takes the yes back.
     */
    public function handle(ForbidNotesReadingData $data): void
    {
        $this->plans->withdrawApproval($data->approval);
    }
}
