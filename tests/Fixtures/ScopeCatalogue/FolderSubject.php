<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScopeCatalogue;

use App\Projects\Dtos\ProjectOwner;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Scopes\Subjects\ProjectSubject;
use App\Support\Resolver\Scopes\Subjects\StatusSubject;
use BackedEnum;

/**
 * A subject whose records belong to a project and have a folder status, and that belong to no actor.
 */
final class FolderSubject implements ProjectSubject, StatusSubject
{
    public static function restrictToProject(JournalBuilder $query, ProjectOwner $owner): void {}

    public static function statusType(): string
    {
        return FolderStatus::class;
    }

    public static function restrictToStatus(JournalBuilder $query, BackedEnum $status): void {}
}
