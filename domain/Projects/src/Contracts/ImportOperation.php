<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;

/**
 * The work of filling a project with the files of one import.
 */
interface ImportOperation extends ApiRecord
{
    /**
     * The project the files are for.
     */
    public string $projectId { get; }
}
