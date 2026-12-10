<?php

declare(strict_types=1);

namespace Domain\Tasks\Policies;

use App\Access\Contracts\Policy;
use App\Agents\Enums\AccessType;
use Domain\Tasks\Models\Task;

/**
 * Task grants govern authoring and working a run; holding the grant is enough.
 */
final readonly class TaskPolicy implements Policy
{
    public const array AUTHOR_ACCESSES = [
        AccessType::View,
        AccessType::Create,
        AccessType::Update,
        AccessType::Admin,
    ];

    public static function model(): string
    {
        return Task::class;
    }
}
