<?php

declare(strict_types=1);

namespace App\Inboxes\Policies;

use App\Access\Contracts\RecordPolicy;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Agents\Enums\AccessType;
use App\Inboxes\Models\Inbox;
use Illuminate\Auth\Access\Response;

/**
 * Who may open an inbox, change who is in one and leave one: every inbox member may open one and leave one it is in,
 * and only an actor granted Edit changes its members. Changing or leaving an inbox needs the caller in it, or the
 * journal.
 */
final readonly class InboxPolicy implements RecordPolicy
{
    public const array MEMBER_ACCESSES = [
        AccessType::Create,
        AccessType::Delete,
    ];

    public const array ACCESSES = [
        AccessType::Create,
        AccessType::Edit,
        AccessType::Delete,
    ];

    public static function model(): string
    {
        return Inbox::class;
    }

    public static function requiresRecord(AccessType $access): bool
    {
        return $access === AccessType::Edit || $access === AccessType::Delete;
    }

    public function permits(Actor $actor, Inbox $inbox, AccessType $access): Response
    {
        $caller = ActorReference::of($actor);

        if ($caller->isSameAs(ActorReference::system()) || $inbox->hasActiveMember($caller)) {
            return Response::allow();
        }

        return Response::deny('The actor is not in this inbox.');
    }
}
