<?php

declare(strict_types=1);

namespace App\Assignments\Policies;

use App\Access\Contracts\Policy;
use App\Agents\Enums\AccessType;
use App\Records\Models\AssignmentRecord;
use App\Support\Assign\AssigneeIdentity;

/**
 * Who may change who holds a record: the grants of the acting actor decide, acquiring for oneself, dispatching to
 * another or letting go; whether the recipient may hold work is the assignee provider's own check.
 */
final readonly class AssignmentPolicy implements Policy
{
    public static function model(): string
    {
        return AssignmentRecord::class;
    }

    /**
     * The access a change of holder asks for: taking the work oneself, handing it to another, or clearing it.
     */
    public static function accessFor(AssigneeIdentity $caller, AssigneeIdentity|null $recipient = null): AccessType
    {
        return match (true) {
            $recipient === null => AccessType::Delete,
            $recipient->isSameAs($caller) => AccessType::TakeAssignment,
            default => AccessType::Delegate,
        };
    }
}
