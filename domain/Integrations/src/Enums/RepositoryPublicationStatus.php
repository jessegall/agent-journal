<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How far the publication of a project to a new repository came.
 */
enum RepositoryPublicationStatus: string
{
    use ComparesSelf;

    case Creating = 'creating';
    case Pushing = 'pushing';
    case Published = 'published';
    case Failed = 'failed';
}
