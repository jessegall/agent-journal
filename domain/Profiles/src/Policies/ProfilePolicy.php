<?php

declare(strict_types=1);

namespace Domain\Profiles\Policies;

use App\Access\Contracts\ScriptEditorPolicy;
use App\Agents\Enums\AccessType;
use Domain\Profiles\Models\Profile;

/** Grants for profile drafts, checks and administration. */
final readonly class ProfilePolicy implements ScriptEditorPolicy
{
    public const array EDITOR_ACCESSES = [
        AccessType::Read,
        AccessType::Edit,
        AccessType::Create,
        AccessType::Execute,
        AccessType::Test,
    ];

    public const array OWNER_ACCESSES = [
        AccessType::ConfigureAgentStart,
        AccessType::AdministerProfiles,
    ];

    public static function editorAccesses(): array
    {
        return self::EDITOR_ACCESSES;
    }

    public static function model(): string
    {
        return Profile::class;
    }
}
