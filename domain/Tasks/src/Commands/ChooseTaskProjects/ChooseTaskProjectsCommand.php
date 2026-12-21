<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ChooseTaskProjects;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Data\ChooseTaskProjectsData;

/**
 * Gives older tasks their project all at once: the ones the journal proposed, and one for the others.
 *
 * @extends TaskCommand<null>
 */
final readonly class ChooseTaskProjectsCommand extends TaskCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public ChooseTaskProjectsData $data) {}
}
