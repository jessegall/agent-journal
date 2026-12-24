<?php

declare(strict_types=1);

namespace App\Engine\Projects\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Why an agent's own folder is not deleted, with the refusal code a caller answers by.
 */
final class ScratchVolumeRefused extends DomainRefusal
{
    /**
     * Refuses a folder whose files are not the ones the user looked at.
     */
    public static function filesChangedSinceLooked(): self
    {
        return new self(
            'scratch_volume.files_changed',
            __('core.engine.projects.scratch_volume_refused.files_changed_since_looked'),
        );
    }

    /**
     * Refuses a folder the agent still works in.
     */
    public static function inUse(): self
    {
        return new self('scratch_volume.in_use', __('core.engine.projects.scratch_volume_refused.in_use'));
    }
}
