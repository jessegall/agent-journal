<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\RequestNotesProgram;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\TestExtension\Data\RequestNotesProgramData;
use Domain\TestExtension\Support\ProgramAllowanceFinder;
use Domain\Toolkits\Contracts\ToolkitsApi;
use Domain\Toolkits\ToolkitsDomain;

#[Handles(RequestNotesProgramCommand::class)]
#[RequiresOptionalDomain(ToolkitsDomain::class)]
final readonly class RequestNotesProgramHandler extends CommandHandler
{
    public function __construct(private ToolkitsApi $toolkits, private ProgramAllowanceFinder $allowances) {}

    /**
     * Asks in the name of the user who switched it on, for who may change the agent.
     */
    public function handle(Actor $actor, RequestNotesProgramData $data): void
    {
        $allowance = $this->allowances->find($actor, $data->actor);

        $this->toolkits->addProgramFor($data->actor, $data->program, $allowance->actor_id);
    }
}
