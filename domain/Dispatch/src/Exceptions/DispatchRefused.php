<?php

declare(strict_types=1);

namespace Domain\Dispatch\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A subagent the journal does not start, with what to do instead.
 */
final class DispatchRefused extends DomainRefusal
{
    /**
     * Refuses a start outside a running turn.
     */
    public static function noLiveRun(): self
    {
        return new self('dispatch.live_run', __('dispatch.refused.live_run'));
    }

    /**
     * Refuses a start on a profile that does not exist or is not offered.
     */
    public static function noProfile(): self
    {
        return new self('dispatch.profile', __('dispatch.refused.profile'));
    }

    /**
     * Refuses a start for a profile whose driver has no account.
     */
    public static function noAccount(): self
    {
        return new self('dispatch.account', __('dispatch.refused.account'));
    }

    /**
     * Refuses arguments the tool does not take.
     */
    public static function unknownArguments(): self
    {
        return new self('dispatch.arguments', __('dispatch.refused.arguments'));
    }

    /**
     * Refuses a repeated request whose subagent was deleted.
     */
    public static function assignmentGone(): self
    {
        return new self('dispatch.assignment_gone', __('dispatch.refused.assignment_gone'));
    }

    /**
     * Refuses a subagent that changes files in the parent's own folder.
     */
    public static function writerNeedsTree(): self
    {
        return new self('dispatch.writer_needs_tree', __('dispatch.refused.writer_needs_tree'));
    }
}
