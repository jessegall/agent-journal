<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\Models\ToolkitImage;
use Tests\Support\Attributes\WritesRecords;

/**
 * Says how the build of an image made for a program ended, without building it.
 */
trait SeedsAgentPrograms
{
    /**
     * The image made to give the agent the program.
     */
    protected function programImage(string $agentActorId, string $program): ToolkitImage
    {
        return ToolkitImage::query()->madeFor($agentActorId, $program)->sole();
    }

    /**
     * Stores the image as one somebody else allowed, as when who did may no longer change the agent.
     */
    #[WritesRecords('No command takes away the right of the user who allowed it.')]
    protected function allowProgramBy(ToolkitImage $image, string $userActorId): void
    {
        $image->program_allowed_by = $userActorId;
        $image->save();
    }

    /**
     * Stores the image as one whose build is ready, with what it reaches.
     */
    #[WritesRecords('A build runs in Docker, so its ready end is stored by hand.')]
    protected function endProgramBuild(ToolkitImage $image, ImageStatus $status = ImageStatus::Ready): void
    {
        $image->status = $status;

        if ($status->is(ImageStatus::Ready)) {
            $image->live_digest = str_repeat('a', 64);
            $image->live_keys = $image->toolkits;
        }

        $image->save();
    }
}
