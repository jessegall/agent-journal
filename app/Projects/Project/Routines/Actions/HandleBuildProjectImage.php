<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Actions;

use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Docker\Contracts\DockerApi;
use App\Docker\Exceptions\ImageBuildFailed;
use App\Projects\Project\ProjectFolderService;
use App\Projects\Project\Routines\Actions\Data\BuildProjectImage;

final readonly class HandleBuildProjectImage
{
    public function __construct(private DockerApi $docker, private ProjectFolderService $folders) {}

    public function run(BuildProjectImage $action): ActionResult
    {
        $image = $this->folders->folderImage();

        if ($this->hasDifferentImageName($image, $action)) {
            throw RoutineActionFailed::withCode('project_image_unavailable');
        }

        try {
            $this->docker->buildImage($image);
        } catch (ImageBuildFailed $failure) {
            throw RoutineActionFailed::withCode('project_image_unavailable', $failure);
        }

        return ActionResult::returned(null);
    }

    private function hasDifferentImageName(
        \App\Docker\Dtos\DockerfileImage $image,
        \App\Projects\Project\Routines\Actions\Data\BuildProjectImage $action,
    ): bool
    {
        return $image->name() !== $action->image;
    }
}
