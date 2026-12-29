<?php

declare(strict_types=1);

namespace Domain\Artifacts\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What an artifact is: screens of a design, or one page to read.
 */
enum ArtifactType: string
{
    use ComparesSelf;

    case Design = 'design';
    case Report = 'report';
}
