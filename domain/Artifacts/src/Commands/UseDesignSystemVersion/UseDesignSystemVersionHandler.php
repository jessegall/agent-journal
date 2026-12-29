<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\UseDesignSystemVersion;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Support\DesignSystemService;

#[Handles(UseDesignSystemVersionCommand::class)]
final readonly class UseDesignSystemVersionHandler extends CommandHandler
{
    public function __construct(private DesignSystemService $choosing) {}

    /**
     * Moves each choice the person may change on to the newest version.
     */
    public function handle(UseDesignSystemVersionCommand $command, Artifact $artifact, Actor $actor): void
    {
        $choices = $this->choosing->requireMovableTo($actor, $artifact, $command->data->version);

        foreach ($choices as $choice) {
            $choice->useVersion($artifact);
        }
    }
}
