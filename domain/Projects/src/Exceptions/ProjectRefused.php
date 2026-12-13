<?php

declare(strict_types=1);

namespace Domain\Projects\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Illuminate\Support\Number;

/**
 * Thrown when a change to a project is refused.
 */
final class ProjectRefused extends DomainRefusal
{
    /**
     * The refusal of a link code that is not the one a project waits on, or that ran out.
     */
    public static function linkCodeRefused(): self
    {
        return new self('project.link_code_refused', __('projects.refused.link_code_refused'), 'code');
    }

    /**
     * The refusal of a change to storage work that ended already.
     */
    public static function operationEnded(): self
    {
        return new self('project.operation_ended', __('projects.refused.operation_ended'));
    }

    /**
     * The refusal of new storage while the disk lacks the bytes.
     */
    public static function diskFull(int $missingBytes): self
    {
        return new self('project.disk_full', __('projects.refused.disk_full', ['missing' => Number::fileSize($missingBytes)]));
    }

    /**
     * The refusal to delete a project whose volumes would be left without an owner.
     *
     * @param  list<string>  $volumes
     * @return self
     */
    public static function holdsVolumes(array $volumes): self
    {
        return new self('project.holds_volumes', __('projects.refused.holds_volumes', ['volumes' => implode(', ', $volumes)]));
    }

    /**
     * The refusal to confirm or cancel a link that waits for no report.
     */
    public static function nothingReported(): self
    {
        return new self('project.nothing_reported', __('projects.refused.nothing_reported'));
    }

    /**
     * The refusal to cancel access to a folder the agents' Docker was given already.
     */
    public static function accessGiven(): self
    {
        return new self('project.access_given', __('projects.refused.access_given'));
    }

    /**
     * The refusal to connect a folder the project has already.
     */
    public static function folderConnected(): self
    {
        return new self('project.folder_connected', __('projects.refused.folder_connected'));
    }

    /**
     * A folder that is where it should be is reconnected.
     */
    public static function notReconnectable(): self
    {
        return new self('project.not_reconnectable', __('projects.refused.not_reconnectable'));
    }

    /**
     * Files are kept on a machine before a folder there is linked.
     */
    public static function notLinked(): self
    {
        return new self('project.not_linked', __('projects.refused.not_linked'));
    }
}
