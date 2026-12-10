<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Dtos\Support;

use App\Deprecated\Support\Resolver\RecordPage;

/**
 * One page of a project's records, as a caller asks for it.
 *
 * @deprecated
 */
final readonly class ProjectPageSelection
{
    public function __construct(public string $projectId, public RecordPage $page) {}
}
