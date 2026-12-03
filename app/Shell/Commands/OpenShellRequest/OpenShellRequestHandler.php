<?php

declare(strict_types=1);

namespace App\Shell\Commands\OpenShellRequest;

use App\Bus\Contracts\CommandHandler;
use App\Projects\SelectedProject;
use App\Shell\Models\ShellRequest;

final readonly class OpenShellRequestHandler implements CommandHandler
{
    public function __construct(private SelectedProject $projects) {}

    public function handle(OpenShellRequestCommand $command): string
    {
        $actor = $command->dispatchedBy();

        $open = ShellRequest::query()
            ->byActor($actor)
            ->forOperation($command->operation, $command->bindingDigest)
            ->stillOpen()
            ->lockForUpdate()
            ->first();

        if ($open !== null) {
            return $open->getKey();
        }

        return ShellRequest::create($this->projects->find(), $actor, $command)->getKey();
    }
}
