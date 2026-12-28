<?php

declare(strict_types=1);

namespace Domain\Projects\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A file on the user's machine that an agent cannot read or write that way.
 */
final class FolderFileRefused extends DomainRefusal
{
    /**
     * The file is not there.
     */
    public static function missing(string $path): self
    {
        return new self('project.folder_file_missing', __('projects.refused.folder_file_missing', ['path' => $path]));
    }

    /**
     * The file is larger than one call reads.
     */
    public static function tooLarge(string $path): self
    {
        return new self('project.folder_file_large', __('projects.refused.folder_file_large', ['path' => $path]));
    }

    /**
     * The file changed since the agent read it.
     */
    public static function changed(string $path): self
    {
        return new self('project.folder_file_changed', __('projects.refused.folder_file_changed', ['path' => $path]));
    }

    /**
     * The text to replace is not in the file once.
     */
    public static function pieceNotFound(string $path): self
    {
        return new self('project.folder_file_piece', __('projects.refused.folder_file_piece', ['path' => $path]));
    }

    /**
     * So many others wait for a machine that this one was not started.
     */
    public static function busy(string $path): self
    {
        return new self('project.folder_file_busy', __('projects.refused.folder_file_busy', ['path' => $path]));
    }

    /**
     * The machine still works on it, so nobody knows yet whether it was done.
     */
    public static function stillRuns(string $path, string $workId): self
    {
        return new self('project.folder_file_still_runs', __('projects.refused.folder_file_still_runs', [
            'path' => $path,
            'work' => $workId,
        ]));
    }

    /**
     * The machine could not do it, with what its command printed.
     *
     * @param  string  $path
     * @param  Option<string>  $reason
     * @return self
     */
    public static function failed(string $path, Option $reason = new None()): self
    {
        return new self('project.folder_file_failed', __('projects.refused.folder_file_failed', [
            'path' => $path,
            'reason' => $reason->map(trim(...))->getOrElse(__('projects.refused.folder_file_no_reason')),
        ]));
    }
}
