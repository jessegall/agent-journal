<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The reason the agent kept its previous image to preserve its conversation.
 */
enum ImageResumeBlock: string
{
    use ComparesSelf;

    case None = 'none';
    case VersionChanged = 'version_changed';
    case VersionUnknown = 'version_unknown';
    case ResumeFailed = 'resume_failed';
}
