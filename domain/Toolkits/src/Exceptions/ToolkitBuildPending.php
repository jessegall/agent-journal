<?php

declare(strict_types=1);

namespace Domain\Toolkits\Exceptions;

use App\Engine\Drivers\Exceptions\ImageNotReady;

/**
 * Refuses a start while the image with the agent's programs is still being built; the start is tried
 * again once it is ready.
 */
final class ToolkitBuildPending extends ImageNotReady
{
    /**
     * The refusal of a start on the image.
     */
    public static function forStart(): self
    {
        return new self('toolkit.build_pending', __('toolkits.refused.build_pending'));
    }

    /**
     * The refusal of a start on an image that is getting its seal.
     */
    public static function forSeal(): self
    {
        return new self('toolkit.image_preparing', __('toolkits.refused.image_preparing'));
    }
}
