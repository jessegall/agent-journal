<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\CompleteBrief;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Records\RecordReference;

/**
 * Takes the record the acting agent worked on as its report on the brief about it.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class CompleteBriefCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $briefId  the assignment
     * @param  RecordReference  $result  the record the brief is about
     * @param  int  $holderRevision  how often its holder had changed
     */
    public function __construct(
        public string $briefId,
        public RecordReference $result,
        public int $holderRevision,
    ) {}
}
