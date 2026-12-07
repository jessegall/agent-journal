<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Bus\Routines\RoutineRecord;
use App\Docker\Contracts\DockerApi;
use App\Docker\Exceptions\ImageBuildFailed;
use App\Drivers\AgentImageService;
use App\Drivers\Routines\Actions\Data\BuildAgentImage;
use App\Drivers\Routines\ReadWorkSession;
use App\Drivers\Routines\TurnContainerPreparation;

final readonly class HandleBuildAgentImage
{
    public function __construct(
        private DockerApi $docker,
        private AgentImageService $images,
        private TurnContainerPreparation $preparation,
    ) {}

    public function run(BuildAgentImage $action): ActionResult
    {
        $owner = RoutineRecord::reader(ReadWorkSession::class, $action);
        $session = $owner->read()->getOrThrow(RoutineActionFailed::withCode('session_unavailable'));
        $driver = $this->preparation->driver($session);
        $image = $this->images->prepare($driver);

        try {
            $this->docker->buildImage($image);
        } catch (ImageBuildFailed $failure) {
            throw RoutineActionFailed::withCode('container_image_unavailable', $failure);
        }

        return ActionResult::returned(null);
    }
}
