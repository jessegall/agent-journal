<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Actions;

use App\Accounts\Routines\Actions\Data\BuildSignInImage;
use App\Accounts\Routines\SignInContainerPreparation;
use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Docker\Contracts\DockerApi;
use App\Docker\Exceptions\ImageBuildFailed;
use App\Drivers\AgentImageService;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\DriverService;

final readonly class HandleBuildSignInImage
{
    public function __construct(
        private DockerApi $docker,
        private AgentImageService $images,
        private DriverService $drivers,
        private SignInContainerPreparation $preparation,
    ) {}

    public function run(BuildSignInImage $action): ActionResult
    {
        $attempt = $this->preparation->live($action->plan->attempt);
        $driver = $this->drivers->containerDriver($attempt->driver);

        if (! $this->docker->hasImage($driver->name())) {
            $this->build($driver);
        }

        return ActionResult::returned(null);
    }

    private function build(ContainerDriver $driver): void
    {
        $image = $this->images->prepare($driver);

        try {
            $this->docker->buildImage($image);
        } catch (ImageBuildFailed $failure) {
            throw RoutineActionFailed::withCode('sign_in_image_unavailable', $failure);
        }
    }
}
