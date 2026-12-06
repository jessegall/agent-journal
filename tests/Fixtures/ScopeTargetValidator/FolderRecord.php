<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScopeTargetValidator;

use App\Projects\Dtos\ProjectOwner;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A record that belongs to a project and has a folder status, and belongs to no actor.
 */
final class FolderRecord extends Model
{
    /** @param Builder<self> $query */
    #[Scope]
    protected function inProject(Builder $query, ProjectOwner $owner): void {}

    /** @param Builder<self> $query */
    protected function scopeWithStatus(Builder $query, FolderStatus $status): void {}
}
