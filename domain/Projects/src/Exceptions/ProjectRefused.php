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
        return new self('project.link_code_refused', "That link code is not waiting, or it ran out: make a new link line on the project's page.", 'code');
    }
}
