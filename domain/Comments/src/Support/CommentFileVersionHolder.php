<?php

declare(strict_types=1);

namespace Domain\Comments\Support;

use App\Models\Projects\ProjectFile;
use App\Projects\Contracts\HeldFileVersions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * A project file version a comment names is kept: the comment quotes its lines.
 */
final readonly class CommentFileVersionHolder implements HeldFileVersions
{
    public function leaveOutHeld(Builder $versions): void
    {
        $versions->whereNotExists(fn (QueryBuilder $comments) => $comments->from('comments')
            ->join('comment_anchors', 'comment_anchors.comment_id', '=', 'comments.id')
            ->where('comments.target_type', ProjectFile::linkType())
            ->whereColumn('comments.target_id', 'project_file_versions.project_file_id')
            ->whereColumn('comment_anchors.version_id', 'project_file_versions.digest'));
    }
}
