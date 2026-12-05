<?php

declare(strict_types=1);

namespace App\Processes\Policies;

use App\Access\Contracts\Policy;
use App\Agents\Enums\AccessType;
use App\Shell\Models\ShellRequest;

/**
 * Who may act on ShellRequest records; the grant decides, and the handlers keep their own checks.
 */
final readonly class ProcessPolicy implements Policy
{
    public const array RUN_ACCESSES = [
        AccessType::Read,
        AccessType::Create,
        AccessType::Edit,
        AccessType::Execute,
        AccessType::Test,
    ];

    public static function model(): string
    {
        return ShellRequest::class;
    }
}
