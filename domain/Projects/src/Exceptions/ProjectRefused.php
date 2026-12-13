<?php

declare(strict_types=1);

namespace Domain\Projects\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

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
}
