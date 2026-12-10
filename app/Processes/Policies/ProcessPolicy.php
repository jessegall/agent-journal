<?php

declare(strict_types=1);

namespace App\Processes\Policies;

use App\Access\Contracts\Policy;
use App\Agents\Enums\AccessType;
use App\Shell\Models\ShellRequest;

/**
 * Who may act on ShellRequest records: the grant decides.
 */
final readonly class ProcessPolicy implements Policy
{
    public const array RUN_ACCESSES = [
        AccessType::View,
        AccessType::Create,
        AccessType::Update,
        AccessType::Execute,
        AccessType::Test,
    ];

    public static function model(): string
    {
        return ShellRequest::class;
    }
}
