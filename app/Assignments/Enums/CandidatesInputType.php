<?php

declare(strict_types=1);

namespace App\Assignments\Enums;

/**
 * What candidates reference must carry for candidates: nothing beyond its key, a target record, or a list of record ids.
 */
enum CandidatesInputType: string
{
    case None = 'none';
    case Target = 'target';
    case RecordIds = 'record_ids';
}
