<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\CreateDemo;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Demos\Data\MakeDemoData;
use Domain\Demos\Resources\DemoResource;
use Domain\Projects\Models\Project;

/**
 * Makes the demo of one saved commit of a project and starts it; gives the one there is when it has one.
 *
 * @extends Command<DemoResource>
 */
#[Policy(Project::class, Authorize::Update)]
final readonly class CreateDemoCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public MakeDemoData $data,
        public int $sourceBytes = 0,
    ) {}
}
